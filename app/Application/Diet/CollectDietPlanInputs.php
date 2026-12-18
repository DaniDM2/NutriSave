<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\Exceptions\MemberProfileMissing;
use App\Domain\Diet\Exceptions\MemberSnapshotExpired;
use App\Domain\Diet\Exceptions\MemberSnapshotMissing;
use App\Domain\Diet\ValueObjects\DietPlanInputs;
use App\Domain\Diet\ValueObjects\MemberDietInput;
use App\Domain\Diet\ValueObjects\PlanWindow;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\Contracts\ProfileRepository;
use App\Domain\Profile\ValueObjects\EnergyTargets;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Progress\ProgressAnalysisStatus;
use DateTimeImmutable;

final readonly class CollectDietPlanInputs
{
    public function __construct(
        private ProfileRepository $profiles,
        private BodySnapshotRepository $snapshots,
        private FoodPreferenceRepository $preferences,
        private ProgressAnalysisRepository $analyses,
    ) {}

    public function handle(Household $household, PlanWindow $window, DateTimeImmutable $now): DietPlanInputs
    {
        if ($household->id === null) {
            throw new NotHouseholdMember;
        }

        $members = [];

        foreach ($household->members as $member) {
            $profile = $this->profiles->findByUserId($member->userId);

            if ($profile === null || $profile->id === null) {
                throw new MemberProfileMissing;
            }

            $history = $this->snapshots->listByUserId($member->userId);
            $snapshot = $history[0] ?? null;

            if ($snapshot === null) {
                throw new MemberSnapshotMissing;
            }

            if ($snapshot->isStale($profile->cadence, $now)) {
                throw new MemberSnapshotExpired;
            }

            $previous = $history[1] ?? null;
            $analysis = $snapshot->id === null
                ? null
                : $this->analyses->findByBodySnapshotId($snapshot->id);
            $ready = $analysis !== null && $analysis->status === ProgressAnalysisStatus::Ready;

            $members[] = new MemberDietInput(
                $member->userId,
                $profile->goal,
                $snapshot->weight,
                $snapshot->recordedAt,
                EnergyTargets::for($profile, $snapshot->weight, $now),
                $this->preferences->listExcludesForUser($household->id, $member->userId),
                $snapshot->id,
                $profile->sex,
                $profile->ageOn($now),
                $profile->height->centimeters,
                $profile->activityLevel,
                $profile->sports,
                $snapshot->bmi->value,
                $snapshot->bodyFat?->value,
                $snapshot->muscle?->value,
                $snapshot->water?->value,
                $previous?->weight,
                $previous?->recordedAt,
                $previous?->bodyFat?->value,
                $previous?->muscle?->value,
                $previous?->water?->value,
                $ready ? $analysis->summary : null,
                $ready ? $analysis->recommendation : null,
            );
        }

        $includes = [];

        foreach ($this->preferences->listIncludes($household->id) as $include) {
            $includes[] = $include->name;
        }

        return new DietPlanInputs($window, $includes, $members);
    }
}
