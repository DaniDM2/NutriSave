<?php

declare(strict_types=1);

namespace App\Domain\Diet\Contracts;

use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Household\ValueObjects\HouseholdId;

interface DietPlanRepository
{
    public function save(DietPlan $plan): DietPlan;

    public function findById(DietPlanId $id): ?DietPlan;

    public function findByHouseholdAndHash(HouseholdId $householdId, InputHash $hash): ?DietPlan;

    public function findLatestReadyByHousehold(HouseholdId $householdId): ?DietPlan;

    /**
     * @return list<DietPlan>
     */
    public function findByHousehold(HouseholdId $householdId): array;
}
