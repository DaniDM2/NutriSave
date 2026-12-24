<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanGenerationQueue;
use App\Domain\Diet\ValueObjects\DietPlanId;

final readonly class QueueDietPlanGeneration
{
    public function __construct(
        private DietPlanGenerationQueue $queue,
    ) {}

    public function handle(DietPlanId $planId): void
    {
        $this->queue->enqueue($planId);
    }
}
