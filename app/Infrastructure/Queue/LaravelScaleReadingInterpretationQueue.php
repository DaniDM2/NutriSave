<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Profile\Contracts\ScaleReadingInterpretationQueue;
use App\Domain\Shared\ValueObjects\UserId;

final class LaravelScaleReadingInterpretationQueue implements ScaleReadingInterpretationQueue
{
    /**
     * @param  list<AiImage>  $images
     */
    public function enqueue(UserId $userId, array $images): void
    {
        InterpretScaleReadingJob::dispatch(
            $userId->value,
            array_map(
                fn (AiImage $image): array => [
                    'path' => $image->path,
                    'mimeType' => $image->mimeType,
                ],
                $images,
            ),
        );
    }
}
