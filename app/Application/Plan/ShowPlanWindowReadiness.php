<?php

declare(strict_types=1);

namespace App\Application\Plan;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\ValueObjects\HouseholdMember;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\Contracts\ProfileRepository;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;

final readonly class ShowPlanWindowReadiness
{
    public function __construct(
        private HouseholdRepository $households,
        private ProfileRepository $profiles,
        private BodySnapshotRepository $snapshots,
        private UserDirectory $users,
    ) {}

    public function handle(UserId $userId, ?DateTimeImmutable $now = null): ?PlanWindowReadinessView
    {
        $now ??= new DateTimeImmutable;
        $household = $this->households->findByUserId($userId);

        if ($household === null || $household->id === null) {
            return null;
        }

        $records = $this->users->findByIds(
            array_map(
                fn (HouseholdMember $member): UserId => $member->userId,
                $household->members,
            ),
        );
        $members = [];

        foreach ($household->members as $member) {
            $record = $records[$member->userId->value] ?? null;
            $members[] = new PlanWindowMemberView(
                $member->userId,
                $record === null ? '' : $record->name,
                $this->readiness($member->userId, $now),
            );
        }

        return new PlanWindowReadinessView($members);
    }

    private function readiness(UserId $userId, DateTimeImmutable $now): MemberSnapshotReadiness
    {
        $profile = $this->profiles->findByUserId($userId);

        if ($profile === null || $profile->id === null) {
            return MemberSnapshotReadiness::MissingProfile;
        }

        $snapshot = $this->snapshots->findLatestByUserId($userId);

        if ($snapshot === null) {
            return MemberSnapshotReadiness::MissingSnapshot;
        }

        if ($snapshot->isStale($profile->cadence, $now)) {
            return MemberSnapshotReadiness::Stale;
        }

        return MemberSnapshotReadiness::Current;
    }
}
