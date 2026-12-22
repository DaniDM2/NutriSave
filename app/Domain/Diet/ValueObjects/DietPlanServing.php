<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDayIndex;
use App\Domain\Diet\Exceptions\InvalidDayLabel;
use App\Domain\Diet\MealSlot;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class DietPlanServing
{
    public string $dayLabel;

    public function __construct(
        public int $dayIndex,
        string $dayLabel,
        public MealSlot $meal,
        public FoodName $food,
        public UserId $memberId,
        public Grams $grams,
    ) {
        if ($dayIndex < 0) {
            throw new InvalidDayIndex;
        }

        $label = trim($dayLabel);

        if ($label === '' || mb_strlen($label) > 80) {
            throw new InvalidDayLabel;
        }

        $this->dayLabel = $label;
    }
}
