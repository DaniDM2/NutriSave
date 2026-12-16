<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Preference\Exceptions\InvalidFoodName;
use App\Domain\Preference\ValueObjects\FoodName;

final readonly class DietFood
{
    public FoodName $name;

    /**
     * @param  list<MemberPortion>  $portions
     */
    public function __construct(
        string $name,
        public array $portions,
    ) {
        try {
            $this->name = new FoodName($name);
        } catch (InvalidFoodName) {
            throw new InvalidDietMenu;
        }

        if ($portions === []) {
            throw new InvalidDietMenu;
        }

        $seen = [];

        foreach ($portions as $portion) {
            if (! $portion instanceof MemberPortion || isset($seen[$portion->userId->value])) {
                throw new InvalidDietMenu;
            }

            $seen[$portion->userId->value] = true;
        }
    }
}
