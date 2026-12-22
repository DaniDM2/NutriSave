<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Preference\Exceptions\DuplicateFoodExclude;
use App\Domain\Preference\Exceptions\DuplicateFoodInclude;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use App\Domain\Shared\ValueObjects\UserId;

final class InMemoryFoodPreferenceRepository implements FoodPreferenceRepository
{
    /** @var array<int, FoodInclude> */
    private array $includes = [];

    /** @var array<int, FoodExclude> */
    private array $excludes = [];

    private int $nextId = 1;

    public function addInclude(FoodInclude $include): FoodInclude
    {
        foreach ($this->includes as $existing) {
            if ($this->sameHousehold($existing->householdId, $include->householdId)
                && $this->sameName($existing->name->value, $include->name->value)) {
                throw new DuplicateFoodInclude;
            }
        }

        $saved = $include->withId(new FoodPreferenceId($this->nextId));
        $this->nextId++;
        $this->includes[$saved->id->value] = $saved;

        return $saved;
    }

    public function removeInclude(FoodPreferenceId $id): void
    {
        unset($this->includes[$id->value]);
    }

    public function listIncludes(HouseholdId $householdId): array
    {
        $listed = [];

        foreach ($this->includes as $include) {
            if ($this->sameHousehold($include->householdId, $householdId)) {
                $listed[] = $include;
            }
        }

        return $listed;
    }

    public function addExclude(FoodExclude $exclude): FoodExclude
    {
        foreach ($this->excludes as $existing) {
            if ($this->sameHousehold($existing->householdId, $exclude->householdId)
                && $existing->userId->value === $exclude->userId->value
                && $this->sameName($existing->name->value, $exclude->name->value)) {
                throw new DuplicateFoodExclude;
            }
        }

        $saved = $exclude->withId(new FoodPreferenceId($this->nextId));
        $this->nextId++;
        $this->excludes[$saved->id->value] = $saved;

        return $saved;
    }

    public function removeExclude(FoodPreferenceId $id): void
    {
        unset($this->excludes[$id->value]);
    }

    public function listExcludesForUser(HouseholdId $householdId, UserId $userId): array
    {
        $listed = [];

        foreach ($this->excludes as $exclude) {
            if ($this->sameHousehold($exclude->householdId, $householdId)
                && $exclude->userId->value === $userId->value) {
                $listed[] = $exclude;
            }
        }

        return $listed;
    }

    private function sameHousehold(HouseholdId $left, HouseholdId $right): bool
    {
        return $left->value === $right->value;
    }

    private function sameName(string $left, string $right): bool
    {
        return mb_strtolower($left) === mb_strtolower($right);
    }
}
