<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Profile\InterpretScaleReading;
use App\Domain\Ai\ValueObjects\AiImage;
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
    ) {}

    public function handle(InterpretScaleReading $interpret): void
    {
        $images = [];

        foreach ($this->images as $image) {
            $images[] = new AiImage($image['path'], $image['mimeType']);
        }

        $interpret->handle($images);
    }
}
