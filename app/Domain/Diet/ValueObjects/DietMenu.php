<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDietMenu;

final readonly class DietMenu
{
    /**
     * @param  list<DietDay>  $days
     */
    public function __construct(
        public array $days,
    ) {
        if ($days === []) {
            throw new InvalidDietMenu;
        }

        $seen = [];

        foreach ($days as $day) {
            if (! $day instanceof DietDay || isset($seen[$day->index])) {
                throw new InvalidDietMenu;
            }

            $seen[$day->index] = true;
        }
    }
}
