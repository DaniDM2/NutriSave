<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ShowPendingDietPlan
{
    public function __construct(
        private HouseholdRepository $households,
        private DietPlanRepository $plans,
        private DietPlanPdfStore $files,
    ) {}

    public function handle(UserId $memberId): ?DietPlanProgress
    {
        $household = $this->households->findByUserId($memberId);

        if ($household === null || $household->id === null) {
            return null;
        }

        $pending = $this->latestPending($this->plans->findByHousehold($household->id));

        if ($pending === null || $pending->id === null) {
            return null;
        }

        return new DietPlanProgress(
            $pending->id,
            $pending->status,
            $pending->status === DietPlanStatus::Ready
                && $pending->pdfPath !== null
                && $this->files->exists($pending->pdfPath),
        );
    }

    /**
     * @param  list<DietPlan>  $plans
     */
    private function latestPending(array $plans): ?DietPlan
    {
        $latest = null;

        foreach ($plans as $plan) {
            if ($plan->status !== DietPlanStatus::Pending || $plan->id === null) {
                continue;
            }

            if ($latest === null || $plan->id->value > $latest->id->value) {
                $latest = $plan;
            }
        }

        return $latest;
    }
}
