<?php

declare(strict_types=1);

namespace App\Domain\Preference\ValueObjects;

use App\Domain\Preference\Exceptions\InvalidFoodName;

final readonly class FoodName
{
    public string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);

        if ($trimmed === '' || mb_strlen($trimmed) > 80) {
            throw new InvalidFoodName;
        }

        $this->value = $trimmed;
    }
}
