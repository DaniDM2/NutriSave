<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\DietPlanPdfMissing;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Pdf\ValueObjects\PdfDocument;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class DownloadDietPlanPdf
{
    public function __construct(
        private DietPlanRepository $plans,
        private HouseholdRepository $households,
        private DietPlanPdfStore $files,
    ) {}

    public function handle(UserId $actorId, DietPlanId $planId): PdfDocument
    {
        $plan = $this->planForMember($actorId, $planId);

        if ($plan->pdfPath === null || ! $this->files->exists($plan->pdfPath)) {
            throw new DietPlanPdfMissing;
        }

        return new PdfDocument(
            'nutrisave-dieta-'.$planId->value.'.pdf',
            $this->files->get($plan->pdfPath),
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
