<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Pdf\Contracts\PdfGenerator;
use App\Domain\Pdf\ValueObjects\PdfDocument;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;

final readonly class RenderDietPlanPdf
{
    public function __construct(
        private DietPlanRepository $plans,
        private HouseholdRepository $households,
        private UserDirectory $users,
        private PdfGenerator $pdf,
    ) {}

    public function handle(DietPlanId $id): PdfDocument
    {
        $plan = $this->plans->findById($id);

        if ($plan === null || $plan->id === null) {
            throw new DietPlanNotFound;
        }

        if ($plan->servings === []) {
            throw new InvalidDietMenu;
        }

        $household = $this->households->findById($plan->householdId);

        if ($household === null) {
            throw new NotHouseholdMember;
        }

        $memberIds = [];

        foreach ($household->members as $member) {
            $memberIds[] = $member->userId;
        }

        $records = $this->users->findByIds($memberIds);

        return $this->pdf->fromView('pdf.diet-plan', [
            'householdName' => $household->name->value,
            'durationDays' => $plan->durationDays,
            'table' => DietPlanTable::from($plan, $this->members($memberIds, $records)),
        ], 'nutrisave-dieta-'.$plan->id->value.'.pdf');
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
