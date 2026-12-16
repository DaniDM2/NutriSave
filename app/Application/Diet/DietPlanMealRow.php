<?php

declare(strict_types=1);

namespace App\Application\Diet;

final readonly class DietPlanMealRow
{
    /**
     * @param  list<list<DietPlanFoodLine>>  $cells
     */
    public function __construct(
        public string $label,
        public array $cells,
    ) {}
}
