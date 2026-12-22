<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;

final readonly class ShowLatestDietPlan
{
    public function __construct(
        private HouseholdRepository $households,
        private DietPlanRepository $plans,
        private UserDirectory $users,
        private DietPlanPdfStore $files,
    ) {}

    public function handle(UserId $memberId): ?LatestDietPlanView
    {
        $household = $this->households->findByUserId($memberId);

        if ($household === null || $household->id === null) {
            return null;
        }

        $plan = $this->plans->findLatestReadyByHousehold($household->id);

        if ($plan === null || $plan->id === null) {
            return null;
        }

        $memberIds = [];

        foreach ($household->members as $member) {
            $memberIds[] = $member->userId;
        }

        return new LatestDietPlanView(
            $plan->id,
            $plan->generatedAt,
            $plan->status === DietPlanStatus::Ready
                && $plan->pdfPath !== null
                && $this->files->exists($plan->pdfPath),
            DietPlanTable::from($plan, $this->members($memberIds, $this->users->findByIds($memberIds))),
        );
    }

    /**
     * @param  list<UserId>  $memberIds
     * @param  array<int, UserRecord>  $records
     * @return list<array{userId: UserId, name: string}>
     */
    private function members(array $memberIds, array $records): array
    {
        $members = [];

        foreach ($memberIds as $memberId) {
            $members[] = [
                'userId' => $memberId,
                'name' => $records[$memberId->value]->name ?? (string) $memberId->value,
            ];
        }

        return $members;
    }
}
