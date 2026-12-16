<?php

declare(strict_types=1);

namespace App\Domain\Preference\Contracts;

use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use App\Domain\Shared\ValueObjects\UserId;

interface FoodPreferenceRepository
{
    public function addInclude(FoodInclude $include): FoodInclude;

    public function removeInclude(FoodPreferenceId $id): void;

    /**
     * @return list<FoodInclude>
     */
    public function listIncludes(HouseholdId $householdId): array;

    public function addExclude(FoodExclude $exclude): FoodExclude;

    public function removeExclude(FoodPreferenceId $id): void;

    /**
     * @return list<FoodExclude>
     */
    public function listExcludesForUser(HouseholdId $householdId, UserId $userId): array;
}
