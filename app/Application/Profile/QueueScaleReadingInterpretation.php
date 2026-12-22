<?php

declare(strict_types=1);

namespace App\Application\Profile;

use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Profile\Contracts\ScaleReadingInterpretationQueue;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class QueueScaleReadingInterpretation
{
    public function __construct(
        private ScaleReadingInterpretationQueue $queue,
    ) {}

    /**
     * @param  list<AiImage>  $images
     */
    public function handle(UserId $userId, array $images): void
    {
        $this->queue->enqueue($userId, $images);
    }
}
