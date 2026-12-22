<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDietMenu;

final readonly class DietDay
{
    public string $label;

    /**
     * @param  list<DietMeal>  $meals
     */
    public function __construct(
        public int $index,
        string $label,
        public array $meals,
    ) {
        if ($index < 0) {
            throw new InvalidDietMenu;
        }

        $trimmed = trim($label);

        if ($trimmed === '' || mb_strlen($trimmed) > 80) {
            throw new InvalidDietMenu;
        }

        $this->label = $trimmed;

        if ($meals === []) {
            throw new InvalidDietMenu;
        }

        $seen = [];

        foreach ($meals as $meal) {
            if (! $meal instanceof DietMeal || isset($seen[$meal->meal])) {
                throw new InvalidDietMenu;
            }

            $seen[$meal->meal] = true;
        }
    }
}
