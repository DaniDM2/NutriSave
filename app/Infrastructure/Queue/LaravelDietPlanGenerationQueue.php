<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Domain\Diet\Contracts\DietPlanGenerationQueue;
use App\Domain\Diet\ValueObjects\DietPlanId;

final class LaravelDietPlanGenerationQueue implements DietPlanGenerationQueue
{
    public function enqueue(DietPlanId $planId): void
    {
        GenerateDietPlanJob::dispatch($planId->value);
    }
}
