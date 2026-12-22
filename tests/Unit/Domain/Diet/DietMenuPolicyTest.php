<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\DietMenuPolicy;
use App\Domain\Diet\Exceptions\AllergenInMenu;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\Exceptions\MissingMemberPortion;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\MemberPortion;
use App\Domain\Diet\ValueObjects\PlanDay;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class DietMenuPolicyTest extends TestCase
{
    private DietMenuPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new DietMenuPolicy;
    }

    public function test_it_accepts_a_menu_that_matches_the_days_and_members(): void
    {
        $this->policy->assertAcceptable(
            $this->menu('Avena'),
            [new PlanDay(0, 'Lunes', Weekday::Monday)],
            [new UserId(1), new UserId(2)],
            [$this->exclude('Brócoli', ExclusionReason::Dislike)],
        );

        $this->assertTrue(true);
    }

    public function test_it_rejects_an_allergen_contained_in_the_food_name(): void
    {
        $this->expectException(AllergenInMenu::class);

        $this->policy->assertAcceptable(
            $this->menu('Leche desnatada'),
            [new PlanDay(0, 'Lunes', Weekday::Monday)],
            [new UserId(1), new UserId(2)],
            [$this->exclude('leche', ExclusionReason::Allergy)],
        );
    }

    public function test_it_rejects_a_food_that_misses_a_member(): void
    {
        $this->expectException(MissingMemberPortion::class);

        $menu = new DietMenu([
            new DietDay(0, 'Lunes', [
                new DietMeal(DietMeal::BREAKFAST, [
                    new DietFood('Avena', [new MemberPortion(1, 40)]),
                ]),
            ]),
        ]);

        $this->policy->assertAcceptable(
            $menu,
            [new PlanDay(0, 'Lunes', Weekday::Monday)],
            [new UserId(1), new UserId(2)],
            [],
        );
    }

    public function test_it_rejects_a_day_label_that_does_not_match_the_window(): void
    {
        $this->expectException(InvalidDietMenu::class);

        $this->policy->assertAcceptable(
            $this->menu('Avena'),
            [new PlanDay(0, 'Martes', Weekday::Tuesday)],
            [new UserId(1), new UserId(2)],
            [],
        );
    }

    private function menu(string $food): DietMenu
    {
        return new DietMenu([
            new DietDay(0, 'Lunes', [
                new DietMeal(DietMeal::BREAKFAST, [
                    new DietFood($food, [
                        new MemberPortion(1, 60),
                        new MemberPortion(2, 40),
                    ]),
                ]),
            ]),
        ]);
    }

    private function exclude(string $name, ExclusionReason $reason): FoodExclude
    {
        return FoodExclude::create(
            new HouseholdId(1),
            new UserId(1),
            new FoodName($name),
            $reason,
        );
    }
}
