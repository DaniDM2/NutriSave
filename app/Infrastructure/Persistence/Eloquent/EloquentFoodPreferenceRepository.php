<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Preference\Exceptions\DuplicateFoodExclude;
use App\Domain\Preference\Exceptions\DuplicateFoodInclude;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use App\Domain\Shared\ValueObjects\UserId;
use App\Models\FoodPreference as FoodPreferenceModel;
use Illuminate\Database\UniqueConstraintViolationException;

final class EloquentFoodPreferenceRepository implements FoodPreferenceRepository
{
    private const KIND_INCLUDE = 'include';

    private const KIND_EXCLUDE = 'exclude';

    public function addInclude(FoodInclude $include): FoodInclude
    {
        $this->assertIncludeIsUnique($include);

        try {
            $model = FoodPreferenceModel::query()->create([
                'household_id' => $include->householdId->value,
                'user_id' => null,
                'kind' => self::KIND_INCLUDE,
                'name' => $include->name->value,
                'reason' => null,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new DuplicateFoodInclude;
        }

        return $include->withId(new FoodPreferenceId((int) $model->id));
    }

    public function removeInclude(FoodPreferenceId $id): void
    {
        FoodPreferenceModel::query()
            ->whereKey($id->value)
            ->where('kind', self::KIND_INCLUDE)
            ->delete();
    }

    public function listIncludes(HouseholdId $householdId): array
    {
        $models = FoodPreferenceModel::query()
            ->where('household_id', $householdId->value)
            ->where('kind', self::KIND_INCLUDE)
            ->orderBy('id')
            ->get();

        $includes = [];

        foreach ($models as $model) {
            $includes[] = $this->toInclude($model);
        }

        return $includes;
    }

    public function addExclude(FoodExclude $exclude): FoodExclude
    {
        $this->assertExcludeIsUnique($exclude);

        try {
            $model = FoodPreferenceModel::query()->create([
                'household_id' => $exclude->householdId->value,
                'user_id' => $exclude->userId->value,
                'kind' => self::KIND_EXCLUDE,
                'name' => $exclude->name->value,
                'reason' => $exclude->reason->value,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new DuplicateFoodExclude;
        }

        return $exclude->withId(new FoodPreferenceId((int) $model->id));
    }

    public function removeExclude(FoodPreferenceId $id): void
    {
        FoodPreferenceModel::query()
            ->whereKey($id->value)
            ->where('kind', self::KIND_EXCLUDE)
            ->delete();
    }

    public function listExcludesForUser(HouseholdId $householdId, UserId $userId): array
    {
        $models = FoodPreferenceModel::query()
            ->where('household_id', $householdId->value)
            ->where('user_id', $userId->value)
            ->where('kind', self::KIND_EXCLUDE)
            ->orderBy('id')
            ->get();

        $excludes = [];

        foreach ($models as $model) {
            $excludes[] = $this->toExclude($model);
        }

        return $excludes;
    }

    private function assertIncludeIsUnique(FoodInclude $include): void
    {
        $needle = mb_strtolower($include->name->value);

        $names = FoodPreferenceModel::query()
            ->where('household_id', $include->householdId->value)
            ->where('kind', self::KIND_INCLUDE)
            ->pluck('name');

        foreach ($names as $name) {
            if (mb_strtolower((string) $name) === $needle) {
                throw new DuplicateFoodInclude;
            }
        }
    }

    private function assertExcludeIsUnique(FoodExclude $exclude): void
    {
        $needle = mb_strtolower($exclude->name->value);

        $names = FoodPreferenceModel::query()
            ->where('household_id', $exclude->householdId->value)
            ->where('user_id', $exclude->userId->value)
            ->where('kind', self::KIND_EXCLUDE)
            ->pluck('name');

        foreach ($names as $name) {
            if (mb_strtolower((string) $name) === $needle) {
                throw new DuplicateFoodExclude;
            }
        }
    }

    private function toInclude(FoodPreferenceModel $model): FoodInclude
    {
        return new FoodInclude(
            new HouseholdId((int) $model->household_id),
            new FoodName((string) $model->name),
            new FoodPreferenceId((int) $model->id),
        );
    }

    private function toExclude(FoodPreferenceModel $model): FoodExclude
    {
        return new FoodExclude(
            new HouseholdId((int) $model->household_id),
            new UserId((int) $model->user_id),
            new FoodName((string) $model->name),
            ExclusionReason::from((string) $model->reason),
            new FoodPreferenceId((int) $model->id),
        );
    }
}
