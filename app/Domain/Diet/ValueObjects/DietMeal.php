<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDietMenu;

final readonly class DietMeal
{
    public const BREAKFAST = 'breakfast';

    public const LUNCH = 'lunch';

    public const DINNER = 'dinner';

    public const SNACK = 'snack';

    /**
     * @param  list<DietFood>  $foods
     */
    public function __construct(
        public string $meal,
        public array $foods,
    ) {
        if (! in_array($meal, [self::BREAKFAST, self::LUNCH, self::DINNER, self::SNACK], true)) {
            throw new InvalidDietMenu;
        }

        if ($foods === []) {
            throw new InvalidDietMenu;
        }

        foreach ($foods as $food) {
            if (! $food instanceof DietFood) {
                throw new InvalidDietMenu;
            }
        }
    }
}
