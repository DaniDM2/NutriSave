<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanAlreadyExists;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Household\ValueObjects\HouseholdId;
use DateTimeImmutable;

final class InMemoryDietPlanRepository implements DietPlanRepository
{
    /** @var array<int, DietPlan> */
    private array $plans = [];

    private int $nextId = 1;

    public function save(DietPlan $plan): DietPlan
    {
        if ($plan->id === null) {
            foreach ($this->plans as $existing) {
                if ($existing->householdId->value === $plan->householdId->value
                    && $existing->inputHash->value === $plan->inputHash->value) {
                    throw new DietPlanAlreadyExists;
                }
            }

            $plan = $plan->withId(new DietPlanId($this->nextId));
            $this->nextId++;
        }

        $plan = $this->withStoredGeneratedAt($plan);
        $this->plans[$plan->id->value] = $plan;

        return $plan;
    }

    public function findById(DietPlanId $id): ?DietPlan
    {
        return $this->plans[$id->value] ?? null;
    }

    public function findByHouseholdAndHash(HouseholdId $householdId, InputHash $hash): ?DietPlan
    {
        foreach ($this->plans as $plan) {
            if ($plan->householdId->value === $householdId->value && $plan->inputHash->value === $hash->value) {
                return $plan;
            }
        }

        return null;
    }

    public function findLatestReadyByHousehold(HouseholdId $householdId): ?DietPlan
    {
        $ready = [];

        foreach ($this->plans as $plan) {
            if ($plan->householdId->value !== $householdId->value || $plan->status !== DietPlanStatus::Ready) {
                continue;
            }

            $ready[] = $plan;
        }

        usort(
            $ready,
            function (DietPlan $left, DietPlan $right): int {
                $byDate = ($right->generatedAt ?? new DateTimeImmutable('@0'))
                    <=> ($left->generatedAt ?? new DateTimeImmutable('@0'));

                if ($byDate !== 0) {
                    return $byDate;
                }

                return ($right->id?->value ?? 0) <=> ($left->id?->value ?? 0);
            },
        );

        return $ready[0] ?? null;
    }

    /**
     * @return list<DietPlan>
     */
    public function findByHousehold(HouseholdId $householdId): array
    {
        $plans = [];

        foreach ($this->plans as $plan) {
            if ($plan->householdId->value === $householdId->value) {
                $plans[] = $plan;
            }
        }

        return $plans;
    }

    public function count(): int
    {
        return count($this->plans);
    }

    private function withStoredGeneratedAt(DietPlan $plan): DietPlan
    {
        if ($plan->generatedAt !== null || $plan->id === null) {
            return $plan;
        }

        $stored = ($this->plans[$plan->id->value] ?? null)?->generatedAt;

        return $plan->withGeneratedAt($stored ?? new DateTimeImmutable);
    }
}
