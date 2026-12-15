<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Profile\InterpretScaleReading;
use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class InterpretScaleReadingJob implements ShouldQueue
{
    use Queueable;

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
        } catch (DomainException $exception) {
            if ($this->useFallbackModel) {
                $this->deleteImages();
            }

            $store->put($userId, PendingScaleReading::failed());

            throw $exception;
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
