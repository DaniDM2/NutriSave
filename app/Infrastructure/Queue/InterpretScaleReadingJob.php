<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Profile\InterpretScaleReading;
use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class InterpretScaleReadingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [15, 30];

    /**
     * @param  list<array{path: string, mimeType: string}>  $images
     */
    public function __construct(
        public readonly int $userId,
        public readonly array $images,
        public readonly bool $useFallbackModel = false,
    ) {}

    public function handle(InterpretScaleReading $interpret, PendingScaleReadingStore $store): void
    {
        $userId = new UserId($this->userId);

        try {
            $images = [];

            foreach ($this->images as $image) {
                $images[] = new AiImage($image['path'], $image['mimeType']);
            }

            $reading = $interpret->handle(
                $images,
                $this->useFallbackModel ? AiModelPreference::Fallback : AiModelPreference::Primary,
            );
            $store->put($userId, PendingScaleReading::ready(
                $reading->weightKg,
                $reading->bodyFat,
                $reading->muscle,
                $reading->water,
            ));
            $this->deleteImages();
        } catch (AiStructuredOutputFailed $exception) {
            throw $exception;
        } catch (DomainException $exception) {
            $this->abandon($store);
            $this->fail($exception);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->abandon(app(PendingScaleReadingStore::class));
    }

    private function abandon(PendingScaleReadingStore $store): void
    {
        $store->put(new UserId($this->userId), PendingScaleReading::failed());

        if ($this->useFallbackModel) {
            $this->deleteImages();
        }
    }

    private function deleteImages(): void
    {
        $directories = [];

        foreach ($this->images as $image) {
            if (is_file($image['path'])) {
                unlink($image['path']);
            }

            $directory = dirname($image['path']);

            if ($directory !== '' && $directory !== '.') {
                $directories[$directory] = true;
            }
        }

        foreach (array_keys($directories) as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $entries = array_diff(scandir($directory) ?: [], ['.', '..']);

            if ($entries === []) {
                rmdir($directory);
            }
        }
    }
}
