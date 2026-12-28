<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanAlreadyExists;
use App\Domain\Diet\Exceptions\InvalidWeekdays;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanInputs;
use App\Domain\Diet\ValueObjects\PlanWindow;
use App\Domain\Diet\Weekday;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Progress\Exceptions\ProgressAnalysisPending;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use ValueError;

final readonly class RequestDietPlan
{
    public function __construct(
        private HouseholdRepository $households,
        private CollectDietPlanInputs $inputs,
        private DietPlanRepository $plans,
        private ProgressAnalysisRepository $analyses,
        private DietPlanPdfStore $files,
    ) {}

    /**
     * @param  list<string>  $weekdays
     */
    public function handle(
        UserId $actorId,
        int $durationDays,
        array $weekdays,
        ?DateTimeImmutable $now = null,
    ): DietPlanTicket {
        $now ??= new DateTimeImmutable;
        $household = $this->households->findByUserId($actorId);

        if ($household === null || $household->id === null) {
            throw new NotHouseholdMember;
        }

        $window = new PlanWindow($durationDays, $this->weekdays($weekdays));
        $window->days();
        $inputs = $this->inputs->handle($household, $window, $now);
        $hash = $inputs->hash();
        $existing = $this->plans->findByHouseholdAndHash($household->id, $hash);

        if ($existing?->id !== null && $existing->status === DietPlanStatus::Ready) {
            return new DietPlanTicket(
                $existing->id,
                DietPlanStatus::Ready,
                $existing->pdfPath === null || ! $this->files->exists($existing->pdfPath),
            );
        }

        if ($existing?->id !== null && $existing->status === DietPlanStatus::Pending) {
            return new DietPlanTicket($existing->id, DietPlanStatus::Pending, false);
        }

        $this->assertAnalysesReady($household->id, $inputs);

        if ($existing?->id !== null && $existing->status === DietPlanStatus::Failed) {
            $saved = $this->plans->save(new DietPlan(
                $household->id,
                $hash,
                $window->durationDays,
                $window->weekdays,
                DietPlanStatus::Pending,
                null,
                null,
                [],
                $existing->id,
            ));

            return $this->ticket($saved, true);
        }

        try {
            $saved = $this->plans->save(new DietPlan(
                $household->id,
                $hash,
                $window->durationDays,
                $window->weekdays,
                DietPlanStatus::Pending,
                null,
                null,
                [],
            ));
        } catch (DietPlanAlreadyExists) {
            $existing = $this->plans->findByHouseholdAndHash($household->id, $hash);

            if ($existing?->id === null) {
                throw new DietPlanAlreadyExists;
            }

            return new DietPlanTicket($existing->id, $existing->status, false);
        }

        return $this->ticket($saved, true);
    }

    private function assertAnalysesReady(HouseholdId $householdId, DietPlanInputs $inputs): void
    {
        if ($this->plans->findLatestReadyByHousehold($householdId) === null) {
            return;
        }

        foreach ($inputs->members as $member) {
            if ($member->snapshotId === null || $this->analyses->findByBodySnapshotId($member->snapshotId) === null) {
                throw new ProgressAnalysisPending;
            }
        }
    }

    private function ticket(DietPlan $plan, bool $created): DietPlanTicket
    {
        if ($plan->id === null) {
            throw new DietPlanAlreadyExists;
        }

        return new DietPlanTicket($plan->id, $plan->status, $created);
    }

    /**
     * @param  list<string>  $weekdays
     * @return list<Weekday>
     */
    private function weekdays(array $weekdays): array
    {
        $parsed = [];

        foreach ($weekdays as $weekday) {
            try {
                $parsed[] = Weekday::from($weekday);
            } catch (ValueError) {
                throw new InvalidWeekdays;
            }
        }

        return $parsed;
    }
}
