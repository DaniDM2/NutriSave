<?php

declare(strict_types=1);

namespace App\Domain\Diet\Contracts;

use App\Domain\Diet\ValueObjects\DietPlanId;

interface DietPlanGenerationQueue
{
    public function enqueue(DietPlanId $planId): void;
}
