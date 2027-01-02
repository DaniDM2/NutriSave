<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanAlreadyExists;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use App\Models\DietPlan as DietPlanModel;
use App\Models\DietPlanServing as DietPlanServingModel;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class EloquentDietPlanRepository implements DietPlanRepository
{
    public function save(DietPlan $plan): DietPlan
    {
        try {
            return DB::transaction(function () use ($plan): DietPlan {
                if ($plan->id === null) {
                    $model = DietPlanModel::query()->create($this->attributes($plan));
                    $saved = $this->withStoredGeneratedAt(
                        $plan->withId(new DietPlanId((int) $model->id)),
                        $model,
                    );
                    $this->replaceServings($saved);

                    return $saved;
                }

                $model = DietPlanModel::query()->findOrFail($plan->id->value);
                $model->update($this->attributes($plan));
                $this->replaceServings($plan);

                return $this->withStoredGeneratedAt($plan, $model);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DietPlanAlreadyExists;
        }
    }

    public function findById(DietPlanId $id): ?DietPlan
    {
        $model = DietPlanModel::query()->find($id->value);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByHouseholdAndHash(HouseholdId $householdId, InputHash $hash): ?DietPlan
    {
        $model = DietPlanModel::query()
            ->where('household_id', $householdId->value)
            ->where('input_hash', $hash->value)
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function findLatestReadyByHousehold(HouseholdId $householdId): ?DietPlan
    {
        $model = DietPlanModel::query()
            ->where('household_id', $householdId->value)
            ->where('status', DietPlanStatus::Ready->value)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    /**
     * @return list<DietPlan>
     */
    public function findByHousehold(HouseholdId $householdId): array
    {
        $models = DietPlanModel::query()
            ->where('household_id', $householdId->value)
            ->orderBy('id')
            ->get();

        $plans = [];

        foreach ($models as $model) {
            $plans[] = $this->toDomain($model);
        }

        return $plans;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(DietPlan $plan): array
    {
        return [
            'household_id' => $plan->householdId->value,
            'input_hash' => $plan->inputHash->value,
            'duration_days' => $plan->durationDays,
            'weekdays' => array_map(
                fn (Weekday $weekday): string => $weekday->value,
                $plan->weekdays,
            ),
            'menu_json' => $plan->menuJson,
            'pdf_path' => $plan->pdfPath,
            'status' => $plan->status->value,
        ];
    }

    private function replaceServings(DietPlan $plan): void
    {
        if ($plan->id === null) {
            return;
        }

        DietPlanServingModel::query()
            ->where('diet_plan_id', $plan->id->value)
            ->delete();

        foreach ($plan->servings as $serving) {
            DietPlanServingModel::query()->create([
                'diet_plan_id' => $plan->id->value,
                'day_index' => $serving->dayIndex,
                'day_label' => $serving->dayLabel,
                'meal' => $serving->meal->value,
                'food_name' => $serving->food->value,
                'user_id' => $serving->memberId->value,
                'grams' => $serving->grams->value,
            ]);
        }
    }

    private function toDomain(DietPlanModel $model): DietPlan
    {
        $servings = DietPlanServingModel::query()
            ->where('diet_plan_id', $model->id)
            ->orderBy('day_index')
            ->orderBy('id')
            ->get();

        $mapped = [];

        foreach ($servings as $serving) {
            $mapped[] = new DietPlanServing(
                (int) $serving->day_index,
                (string) $serving->day_label,
                MealSlot::from((string) $serving->meal),
                new FoodName((string) $serving->food_name),
                new UserId((int) $serving->user_id),
                new Grams((int) $serving->grams),
            );
        }

        /** @var list<string> $weekdays */
        $weekdays = $model->weekdays;

        return new DietPlan(
            new HouseholdId((int) $model->household_id),
            new InputHash((string) $model->input_hash),
            (int) $model->duration_days,
            array_map(
                fn (string $weekday): Weekday => Weekday::from($weekday),
                $weekdays,
            ),
            DietPlanStatus::from((string) $model->status),
            $this->menuJson($model->menu_json),
            $model->pdf_path === null ? null : (string) $model->pdf_path,
            $mapped,
            new DietPlanId((int) $model->id),
            $this->generatedAt($model),
        );
    }

    private function withStoredGeneratedAt(DietPlan $plan, DietPlanModel $model): DietPlan
    {
        $generatedAt = $this->generatedAt($model);

        if ($generatedAt === null) {
            return $plan;
        }

        return $plan->withGeneratedAt($generatedAt);
    }

    private function generatedAt(DietPlanModel $model): ?DateTimeImmutable
    {
        $createdAt = $model->created_at;

        if (! $createdAt instanceof DateTimeInterface) {
            return null;
        }

        return DateTimeImmutable::createFromInterface($createdAt);
    }

    private function menuJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
