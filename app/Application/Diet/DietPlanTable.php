<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class DietPlanTable
{
    /**
     * @param  list<DietPlanWeek>  $weeks
     */
    public function __construct(
        public array $weeks,
    ) {}

    /**
     * @param  list<array{userId: UserId, name: string}>  $members
     */
    public static function from(DietPlan $plan, array $members): self
    {
        $grouped = self::group($plan->servings);
        $multiple = count($grouped) > 1;
        $weeks = [];

        foreach ($grouped as $weekIndex => $days) {
            $weeks[] = new DietPlanWeek(
                $multiple ? 'Semana '.($weekIndex + 1) : null,
                self::dayLabels($days),
                self::meals($days, $members),
            );
        }

        return new self($weeks);
    }

    /**
     * @param  list<DietPlanServing>  $servings
     * @return array<int, array<int, array{label: string, meals: array<string, array<string, array<int, int>>>}>>
     */
    private static function group(array $servings): array
    {
        $grouped = [];

        foreach ($servings as $serving) {
            $week = intdiv($serving->dayIndex, 7);
            $day = $serving->dayIndex;
            $meal = $serving->meal->value;
            $food = $serving->food->value;

            if (! isset($grouped[$week][$day])) {
                $grouped[$week][$day] = [
                    'label' => self::shortDayLabel($serving->dayLabel),
                    'meals' => [],
                ];
            }

            $grouped[$week][$day]['meals'][$meal][$food][$serving->memberId->value] = $serving->grams->value;
        }

        ksort($grouped);
        $sorted = [];

        foreach ($grouped as $week => $days) {
            ksort($days);
            $sorted[$week] = $days;
        }

        return $sorted;
    }

    /**
     * @param  array<int, array{label: string, meals: array<string, array<string, array<int, int>>>}>  $days
     * @return list<string>
     */
    private static function dayLabels(array $days): array
    {
        $labels = [];

        foreach ($days as $day) {
            $labels[] = $day['label'];
        }

        return $labels;
    }

    /**
     * @param  array<int, array{label: string, meals: array<string, array<string, array<int, int>>>}>  $days
     * @param  list<array{userId: UserId, name: string}>  $members
     * @return list<DietPlanMealRow>
     */
    private static function meals(array $days, array $members): array
    {
        $rows = [];

        foreach ([MealSlot::Breakfast, MealSlot::Lunch, MealSlot::Dinner, MealSlot::Snack] as $slot) {
            if (! self::weekHasMeal($days, $slot)) {
                continue;
            }

            $rows[] = new DietPlanMealRow(self::mealLabel($slot), self::cells($days, $slot, $members));
        }

        return $rows;
    }

    /**
     * @param  array<int, array{label: string, meals: array<string, array<string, array<int, int>>>}>  $days
     */
    private static function weekHasMeal(array $days, MealSlot $slot): bool
    {
        foreach ($days as $day) {
            if (isset($day['meals'][$slot->value])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{label: string, meals: array<string, array<string, array<int, int>>>}>  $days
     * @param  list<array{userId: UserId, name: string}>  $members
     * @return list<list<DietPlanFoodLine>>
     */
    private static function cells(array $days, MealSlot $slot, array $members): array
    {
        $cells = [];

        foreach ($days as $day) {
            $cells[] = self::foods($day['meals'][$slot->value] ?? [], $members);
        }

        return $cells;
    }

    /**
     * @param  array<string, array<int, int>>  $foods
     * @param  list<array{userId: UserId, name: string}>  $members
     * @return list<DietPlanFoodLine>
     */
    private static function foods(array $foods, array $members): array
    {
        $lines = [];

        foreach ($foods as $name => $gramsByMember) {
            $portions = self::portions($gramsByMember, $members);

            if ($portions === []) {
                continue;
            }

            $lines[] = new DietPlanFoodLine($name, $portions);
        }

        return $lines;
    }

    /**
     * @param  array<int, int>  $gramsByMember
     * @param  list<array{userId: UserId, name: string}>  $members
     * @return list<string>
     */
    private static function portions(array $gramsByMember, array $members): array
    {
        $portions = [];

        foreach ($members as $member) {
            $grams = $gramsByMember[$member['userId']->value] ?? null;

            if ($grams === null) {
                continue;
            }

            $portions[] = $member['name'].' · '.$grams.' g';
        }

        return $portions;
    }

    private static function shortDayLabel(string $label): string
    {
        $separator = ' · ';
        $position = mb_strrpos($label, $separator);

        if ($position === false) {
            return $label;
        }

        return mb_substr($label, $position + mb_strlen($separator));
    }

    private static function mealLabel(MealSlot $meal): string
    {
        return match ($meal) {
            MealSlot::Breakfast => 'Desayuno',
            MealSlot::Lunch => 'Comida',
            MealSlot::Dinner => 'Cena',
            MealSlot::Snack => 'Tentempié',
        };
    }
}
