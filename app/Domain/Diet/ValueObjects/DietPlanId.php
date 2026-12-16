<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDietPlanId;

final readonly class DietPlanId
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw new InvalidDietPlanId;
        }
    }
}
