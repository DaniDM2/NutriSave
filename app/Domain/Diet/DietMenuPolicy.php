<?php

declare(strict_types=1);

namespace App\Domain\Diet;

use App\Domain\Diet\Exceptions\AllergenInMenu;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\Exceptions\MissingMemberPortion;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\MemberPortion;
use App\Domain\Diet\ValueObjects\PlanDay;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class DietMenuPolicy
{
    /**
     * @param  list<PlanDay>  $days
     * @param  list<UserId>  $members
     * @param  list<FoodExclude>  $excludes
     */
    public function assertAcceptable(DietMenu $menu, array $days, array $members, array $excludes): void
    {
        $this->assertDays($menu, $days);
        $expected = [];

        foreach ($members as $member) {
            $expected[$member->value] = true;
        }

        foreach ($menu->days as $day) {
            foreach ($day->meals as $meal) {
                foreach ($meal->foods as $food) {
                    $this->assertPortions($food->portions, $expected);
                    $this->assertNoAllergen($food->name->value, $excludes);
                }
            }
        }
    }

    /**
     * @param  list<PlanDay>  $days
     */
    private function assertDays(DietMenu $menu, array $days): void
    {
        $expected = [];

        foreach ($days as $day) {
            $expected[$day->index] = $day->label;
        }

        if (count($menu->days) !== count($expected)) {
            throw new InvalidDietMenu;
        }

        foreach ($menu->days as $day) {
            if (($expected[$day->index] ?? null) !== $day->label) {
                throw new InvalidDietMenu;
            }
        }
    }

    /**
     * @param  list<MemberPortion>  $portions
     * @param  array<int, true>  $expected
     */
    private function assertPortions(array $portions, array $expected): void
    {
        $covered = [];

        foreach ($portions as $portion) {
            if (! isset($expected[$portion->userId->value])) {
                throw new InvalidDietMenu;
            }

            $covered[$portion->userId->value] = true;
        }

        if (count($covered) !== count($expected)) {
            throw new MissingMemberPortion;
        }
    }

    /**
     * @param  list<FoodExclude>  $excludes
     */
    private function assertNoAllergen(string $foodName, array $excludes): void
    {
        $haystack = mb_strtolower($foodName);

        foreach ($excludes as $exclude) {
            if ($exclude->reason !== ExclusionReason::Allergy) {
                continue;
            }

            $needle = mb_strtolower($exclude->name->value);

            if ($needle !== '' && str_contains($haystack, $needle)) {
                throw new AllergenInMenu;
            }
        }
    }
}
