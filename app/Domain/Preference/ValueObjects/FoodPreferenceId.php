<?php

declare(strict_types=1);

namespace App\Domain\Preference\ValueObjects;

use App\Domain\Preference\Exceptions\InvalidFoodPreferenceId;

final readonly class FoodPreferenceId
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw new InvalidFoodPreferenceId;
        }
    }
}
