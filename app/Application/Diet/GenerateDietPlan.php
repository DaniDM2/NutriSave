<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietMenuPolicy;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanInputsChanged;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\DietPlanInputs;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Diet\ValueObjects\PlanWindow;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Profile\ValueObjects\SportName;
use App\Domain\Shared\Exceptions\DomainException;
use DateTimeImmutable;

final readonly class GenerateDietPlan
{
    public function __construct(
        private DietPlanRepository $plans,
        private HouseholdRepository $households,
        private CollectDietPlanInputs $inputs,
        private AiAgent $agent,
        private DietMenuPolicy $policy = new DietMenuPolicy,
    ) {}

    public function handle(DietPlanId $id, ?DateTimeImmutable $now = null): DietPlan
    {
        $now ??= new DateTimeImmutable;
        $plan = $this->plans->findById($id);

        if ($plan === null) {
            throw new DietPlanNotFound;
        }

        if ($plan->status !== DietPlanStatus::Pending) {
            return $plan;
        }

        try {
            $ready = $this->compose($plan, $now);
        } catch (AiStructuredOutputFailed $exception) {
            throw $exception;
        } catch (DomainException $exception) {
            $this->markFailed($plan);

            throw $exception;
        }

        return $this->plans->save($ready);
    }

    private function compose(DietPlan $plan, DateTimeImmutable $now): DietPlan
    {
        $household = $this->households->findById($plan->householdId);

        if ($household === null) {
            throw new NotHouseholdMember;
        }

        $window = new PlanWindow($plan->durationDays, $plan->weekdays);
        $inputs = $this->inputs->handle($household, $window, $now);

        if ($inputs->hash()->value !== $plan->inputHash->value) {
            throw new DietPlanInputsChanged;
        }

        $menu = $this->agent->composeDietPlan($this->prompt($inputs));
        $memberIds = [];
        $excludes = [];

        foreach ($inputs->members as $member) {
            $memberIds[] = $member->userId;
            array_push($excludes, ...$member->excludes);
        }

        $this->policy->assertAcceptable($menu, $inputs->days(), $memberIds, $excludes);

        if ($plan->id === null) {
            throw new DietPlanNotFound;
        }

        return new DietPlan(
            $plan->householdId,
            $plan->inputHash,
            $plan->durationDays,
            $plan->weekdays,
            DietPlanStatus::Ready,
            $this->menuJson($menu),
            null,
            $this->servings($menu),
            $plan->id,
        );
    }

    private function prompt(DietPlanInputs $inputs): string
    {
        $lines = [
            'Duración: '.$inputs->window->durationDays,
            'Días:',
        ];

        foreach ($inputs->days() as $day) {
            $lines[] = '- '.$day->index.' '.$day->label;
        }

        $names = array_map(
            fn (FoodName $name): string => $name->value,
            $inputs->includes,
        );
        $lines[] = 'Incluir: '.implode(', ', $names);
        $lines[] = 'Miembros:';

        foreach ($inputs->members as $member) {
            $sports = array_map(
                fn (SportName $sport): string => $sport->value,
                $member->sports,
            );
            $lines[] = '- userId '.$member->userId->value
                .' objetivo '.$member->goal->value
                .' peso '.$member->weight->kilograms
                .' objetivoKcal '.$member->targets->targetKcal
                .' proteina '.$member->targets->proteinGrams
                .' grasa '.$member->targets->fatGrams
                .' carbohidratos '.$member->targets->carbohydrateGrams;
            $lines[] = '  sexo '.($member->sex === null ? 'null' : $member->sex->value)
                .' edad '.($member->age ?? 'null')
                .' alturaCm '.($member->heightCm ?? 'null')
                .' actividad '.($member->activityLevel === null ? 'null' : $member->activityLevel->value)
                .' deportes '.($sports === [] ? 'ninguno' : implode(', ', $sports));
            $lines[] = '  imc '.($member->bmi ?? 'null')
                .' grasaPct '.$this->nullable($member->bodyFat)
                .' musculoPct '.$this->nullable($member->muscle)
                .' aguaPct '.$this->nullable($member->water)
                .' fecha '.$member->recordedAt->format('Y-m-d H:i');

            if ($member->previousWeight !== null) {
                $lines[] = '  pesoAnterior '.$member->previousWeight->kilograms
                    .' fechaAnterior '.($member->previousRecordedAt?->format('Y-m-d H:i') ?? 'null')
                    .' grasaAnterior '.$this->nullable($member->previousBodyFat)
                    .' musculoAnterior '.$this->nullable($member->previousMuscle)
                    .' aguaAnterior '.$this->nullable($member->previousWater);
            }

            if ($member->analysisSummary !== null && $member->analysisRecommendation !== null) {
                $lines[] = '  analisis '.$member->analysisSummary;
                $lines[] = '  recomendacion '.$member->analysisRecommendation;
            }

            foreach ($member->excludes as $exclude) {
                $lines[] = '  excluir '.$exclude->reason->value.' '.$exclude->name->value;
            }
        }

        return implode("\n", $lines);
    }

    private function nullable(?float $value): string
    {
        return $value === null ? 'null' : (string) $value;
    }

    /**
     * @return list<DietPlanServing>
     */
    private function servings(DietMenu $menu): array
    {
        $servings = [];

        foreach ($menu->days as $day) {
            foreach ($day->meals as $meal) {
                foreach ($meal->foods as $food) {
                    foreach ($food->portions as $portion) {
                        $servings[] = new DietPlanServing(
                            $day->index,
                            $day->label,
                            MealSlot::from($meal->meal),
                            $food->name,
                            $portion->userId,
                            new Grams($portion->grams),
                        );
                    }
                }
            }
        }

        return $servings;
    }

    private function menuJson(DietMenu $menu): string
    {
        $days = [];

        foreach ($menu->days as $day) {
            $meals = [];

            foreach ($day->meals as $meal) {
                $foods = [];

                foreach ($meal->foods as $food) {
                    $portions = [];

                    foreach ($food->portions as $portion) {
                        $portions[] = [
                            'userId' => $portion->userId->value,
                            'grams' => $portion->grams,
                        ];
                    }

                    $foods[] = [
                        'name' => $food->name->value,
                        'portions' => $portions,
                    ];
                }

                $meals[] = [
                    'meal' => $meal->meal,
                    'foods' => $foods,
                ];
            }

            $days[] = [
                'index' => $day->index,
                'label' => $day->label,
                'meals' => $meals,
            ];
        }

        return json_encode(['days' => $days], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function markFailed(DietPlan $plan): void
    {
        if ($plan->id === null) {
            return;
        }

        $this->plans->save(new DietPlan(
            $plan->householdId,
            $plan->inputHash,
            $plan->durationDays,
            $plan->weekdays,
            DietPlanStatus::Failed,
            null,
            null,
            [],
            $plan->id,
        ));
    }
}
