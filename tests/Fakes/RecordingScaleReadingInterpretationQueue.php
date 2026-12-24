<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Profile\Contracts\ScaleReadingInterpretationQueue;
use App\Domain\Shared\ValueObjects\UserId;

final class RecordingScaleReadingInterpretationQueue implements ScaleReadingInterpretationQueue
{
    /** @var list<array{userId: UserId, images: list<AiImage>}> */
    public array $enqueued = [];

    /**
     * @param  list<AiImage>  $images
     */
    public function enqueue(UserId $userId, array $images): void
    {
        $this->enqueued[] = [
            'userId' => $userId,
            'images' => $images,
        ];
    }
}
