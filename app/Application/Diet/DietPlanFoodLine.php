<?php

declare(strict_types=1);

namespace App\Application\Diet;

final readonly class DietPlanFoodLine
{
    /**
     * @param  list<string>  $portions
     */
    public function __construct(
        public string $name,
        public array $portions,
    ) {}
}
