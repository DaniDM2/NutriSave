<?php

declare(strict_types=1);

namespace App\Application\Diet;

final readonly class DietPlanWeek
{
    /**
     * @param  list<string>  $days
     * @param  list<DietPlanMealRow>  $meals
     */
    public function __construct(
        public ?string $title,
        public array $days,
        public array $meals,
    ) {}
}
