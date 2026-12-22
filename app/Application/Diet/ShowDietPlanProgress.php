<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ShowDietPlanProgress
{
    public function __construct(
        private DietPlanRepository $plans,
        private HouseholdRepository $households,
        private DietPlanPdfStore $files,
    ) {}

    public function handle(UserId $actorId, DietPlanId $planId): DietPlanProgress
    {
        $plan = $this->planForMember($actorId, $planId);

        return new DietPlanProgress(
            $planId,
            $plan->status,
            $plan->status === DietPlanStatus::Ready
                && $plan->pdfPath !== null
                && $this->files->exists($plan->pdfPath),
        );
    }

    private function planForMember(UserId $actorId, DietPlanId $planId): DietPlan
    {
        $plan = $this->plans->findById($planId);

        if ($plan === null) {
            throw new DietPlanNotFound;
        }

        $household = $this->households->findById($plan->householdId);

        if ($household === null || ! $household->hasMember($actorId)) {
            throw new NotHouseholdMember;
        }

        return $plan;
    }
}
