<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;

final readonly class ShowActiveDietPlan
{
    public function __construct(
        private HouseholdRepository $households,
        private DietPlanRepository $plans,
    ) {}

    public function handle(UserId $memberId, ?DateTimeImmutable $now = null): ?ActiveDietPlanView
    {
        $now ??= new DateTimeImmutable;
        $household = $this->households->findByUserId($memberId);

        if ($household === null || $household->id === null) {
            return null;
        }

        $plan = $this->plans->findLatestReadyByHousehold($household->id);

        if ($plan === null || $plan->id === null || $plan->generatedAt === null) {
            return null;
        }

        if (! $plan->isWithinDuration($now)) {
            return null;
        }

        return new ActiveDietPlanView(
            $plan->id,
            $plan->generatedAt,
            $plan->durationDays,
        );
    }
}
