<?php

declare(strict_types=1);

namespace App\Domain\Profile\Contracts;

use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Shared\ValueObjects\UserId;

interface ScaleReadingInterpretationQueue
{
    /**
     * @param  list<AiImage>  $images
     */
    public function enqueue(UserId $userId, array $images): void;
}
