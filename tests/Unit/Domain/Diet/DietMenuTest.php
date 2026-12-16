<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\MemberPortion;
use PHPUnit\Framework\TestCase;

class DietMenuTest extends TestCase
{
    public function test_it_accepts_a_day_with_grams_per_member(): void
    {
        $menu = $this->menu();

        $this->assertSame('Lunes', $menu->days[0]->label);
        $this->assertSame(60, $menu->days[0]->meals[0]->foods[0]->portions[0]->grams);
        $this->assertSame(2, $menu->days[0]->meals[0]->foods[0]->portions[1]->userId->value);
    }

    public function test_it_rejects_an_empty_menu(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new DietMenu([]);
    }

    public function test_it_rejects_a_repeated_day_index(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new DietMenu([$this->day(), $this->day()]);
    }

    public function test_it_rejects_an_unknown_meal(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new DietMeal('brunch', [
            new DietFood('Avena', [new MemberPortion(1, 40)]),
        ]);
    }

    public function test_it_rejects_zero_grams(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new MemberPortion(1, 0);
    }

    public function test_it_rejects_a_blank_food_name(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new DietFood('   ', [new MemberPortion(1, 40)]);
    }

    public function test_it_rejects_two_portions_for_the_same_member(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new DietFood('Avena', [
            new MemberPortion(1, 40),
            new MemberPortion(1, 50),
        ]);
    }

    public function test_it_rejects_a_blank_day_label(): void
    {
        $this->expectException(InvalidDietMenu::class);

        new DietDay(0, '  ', [
            new DietMeal(DietMeal::BREAKFAST, [
                new DietFood('Avena', [new MemberPortion(1, 40)]),
            ]),
        ]);
    }

    private function menu(): DietMenu
    {
        return new DietMenu([$this->day()]);
    }

    private function day(): DietDay
    {
        return new DietDay(0, '  Lunes  ', [
            new DietMeal(DietMeal::BREAKFAST, [
                new DietFood('Avena', [
                    new MemberPortion(1, 60),
                    new MemberPortion(2, 40),
                ]),
            ]),
        ]);
    }
}
