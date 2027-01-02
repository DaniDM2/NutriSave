<?php

declare(strict_types=1);

namespace App\Application\Household;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class LeaveHousehold
{
    public function __construct(
        private HouseholdRepository $households,
        private DietPlanRepository $plans,
        private DietPlanPdfStore $files,
    ) {}

    public function handle(UserId $actorId): void
    {
        $household = $this->households->findByUserId($actorId);

        if ($household === null || $household->id === null) {
            throw new NotHouseholdMember;
        }

        if ($household->isOwner($actorId) && count($household->members) === 1) {
            $this->forgetPdfs($household->id);
            $this->households->delete($household->id);

            return;
        }

        $this->households->save($household->removeMember($actorId));
    }

    private function forgetPdfs(HouseholdId $householdId): void
    {
        foreach ($this->plans->findByHousehold($householdId) as $plan) {
            if ($plan->pdfPath === null) {
                continue;
            }

            $this->files->delete($plan->pdfPath);
        }
    }
}
