<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\Exceptions\InvalidDayIndex;
use App\Domain\Diet\Exceptions\InvalidDayLabel;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class DietPlanServingTest extends TestCase
{
    public function test_it_trims_the_day_label(): void
    {
        $serving = $this->serving('  Lunes  ');

        $this->assertSame('Lunes', $serving->dayLabel);
        $this->assertSame(0, $serving->dayIndex);
        $this->assertSame(MealSlot::Breakfast, $serving->meal);
        $this->assertSame(40, $serving->grams->value);
    }

    public function test_it_rejects_a_negative_day_index(): void
    {
        $this->expectException(InvalidDayIndex::class);

        $this->serving('Lunes', -1);
    }

    public function test_it_rejects_an_empty_day_label(): void
    {
        $this->expectException(InvalidDayLabel::class);

        $this->serving('   ');
    }

    public function test_it_rejects_a_day_label_longer_than_80_characters(): void
    {
        $this->expectException(InvalidDayLabel::class);

        $this->serving(str_repeat('a', 81));
    }

    private function serving(string $label, int $dayIndex = 0): DietPlanServing
    {
        return new DietPlanServing(
            $dayIndex,
            $label,
            MealSlot::Breakfast,
            new FoodName('Avena'),
            new UserId(1),
            new Grams(40),
        );
    }
}
