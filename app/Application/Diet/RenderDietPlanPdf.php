<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Pdf\Contracts\PdfGenerator;
use App\Domain\Pdf\ValueObjects\PdfDocument;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class RenderDietPlanPdf
{
    public function __construct(
        private DietPlanRepository $plans,
        private HouseholdRepository $households,
        private UserDirectory $users,
        private PdfGenerator $pdf,
    ) {}

    public function handle(DietPlanId $id): PdfDocument
    {
        $plan = $this->plans->findById($id);

        if ($plan === null || $plan->id === null) {
            throw new DietPlanNotFound;
        }

        if ($plan->servings === []) {
            throw new InvalidDietMenu;
        }

        $household = $this->households->findById($plan->householdId);

        if ($household === null) {
            throw new NotHouseholdMember;
        }

        $memberIds = [];

        foreach ($household->members as $member) {
            $memberIds[] = $member->userId;
        }

        $records = $this->users->findByIds($memberIds);
        $members = [];

        foreach ($memberIds as $memberId) {
            $members[] = [
                'name' => $records[$memberId->value]->name ?? (string) $memberId->value,
            ];
        }

        return $this->pdf->fromView('pdf.diet-plan', [
            'householdName' => $household->name->value,
            'durationDays' => $plan->durationDays,
            'members' => $members,
            'days' => $this->days($plan, $memberIds),
        ], 'nutrisave-dieta-'.$plan->id->value.'.pdf');
    }

    /**
     * @param  list<UserId>  $memberIds
     * @return list<array{label: string, meals: list<array{label: string, rows: list<array{food: string, grams: list<int|null>}>}>}>
     */
    private function days(DietPlan $plan, array $memberIds): array
    {
        $grouped = [];

        foreach ($plan->servings as $serving) {
            $day = $serving->dayIndex;
            $meal = $serving->meal->value;
            $food = $serving->food->value;

            if (! isset($grouped[$day])) {
                $grouped[$day] = [
                    'label' => $serving->dayLabel,
                    'meals' => [],
                ];
            }

            if (! isset($grouped[$day]['meals'][$meal])) {
                $grouped[$day]['meals'][$meal] = [
                    'label' => $this->mealLabel($serving->meal),
                    'rows' => [],
                ];
            }

            if (! isset($grouped[$day]['meals'][$meal]['rows'][$food])) {
                $grouped[$day]['meals'][$meal]['rows'][$food] = [
                    'food' => $food,
                    'byMember' => [],
                ];
            }

            $grouped[$day]['meals'][$meal]['rows'][$food]['byMember'][$serving->memberId->value] = $serving->grams->value;
        }

        ksort($grouped);
        $days = [];

        foreach ($grouped as $day) {
            $meals = [];

            foreach ([MealSlot::Breakfast, MealSlot::Lunch, MealSlot::Dinner, MealSlot::Snack] as $slot) {
                if (! isset($day['meals'][$slot->value])) {
                    continue;
                }

                $rows = [];

                foreach ($day['meals'][$slot->value]['rows'] as $row) {
                    $grams = [];

                    foreach ($memberIds as $memberId) {
                        $grams[] = $row['byMember'][$memberId->value] ?? null;
                    }

                    $rows[] = [
                        'food' => $row['food'],
                        'grams' => $grams,
                    ];
                }

                $meals[] = [
                    'label' => $day['meals'][$slot->value]['label'],
                    'rows' => $rows,
                ];
            }

            $days[] = [
                'label' => $day['label'],
                'meals' => $meals,
            ];
        }

        return $days;
    }

    private function mealLabel(MealSlot $meal): string
    {
        return match ($meal) {
            MealSlot::Breakfast => 'Desayuno',
            MealSlot::Lunch => 'Comida',
            MealSlot::Dinner => 'Cena',
            MealSlot::Snack => 'Tentempié',
        };
    }
}
