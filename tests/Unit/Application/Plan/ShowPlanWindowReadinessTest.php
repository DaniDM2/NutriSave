<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Plan;

use App\Application\Plan\MemberSnapshotReadiness;
use App\Application\Plan\ShowPlanWindowReadiness;
use App\Application\Profile\CreateProfile;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Profile\SnapshotOrigin;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryProfileRepository;
use Tests\Fakes\InMemoryUserDirectory;

class ShowPlanWindowReadinessTest extends TestCase
{
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-11-24 10:00:00');
    }

    public function test_it_returns_null_when_the_user_has_no_household(): void
    {
        $view = $this->useCase()->handle(new UserId(1), $this->now);

        $this->assertNull($view);
    }

    public function test_it_reports_a_current_member(): void
    {
        $profiles = new InMemoryProfileRepository;
        $snapshots = new InMemoryBodySnapshotRepository;
        $households = new InMemoryHouseholdRepository;
        $users = new InMemoryUserDirectory;
        $userId = new UserId(1);
        $this->seedHousehold($households, $users, [[$userId, 'Ada']]);
        $this->createProfile($profiles, $userId, 14);
        $this->seedSnapshot($snapshots, $userId, new DateTimeImmutable('2026-11-14 10:00:00'));

        $view = $this->useCase($households, $profiles, $snapshots, $users)->handle($userId, $this->now);

        $this->assertNotNull($view);
        $this->assertCount(1, $view->members);
        $this->assertSame($userId, $view->members[0]->userId);
        $this->assertSame('Ada', $view->members[0]->name);
        $this->assertSame(MemberSnapshotReadiness::Current, $view->members[0]->readiness);
    }

    public function test_it_reports_a_stale_member(): void
    {
        $profiles = new InMemoryProfileRepository;
        $snapshots = new InMemoryBodySnapshotRepository;
        $households = new InMemoryHouseholdRepository;
        $users = new InMemoryUserDirectory;
        $userId = new UserId(1);
        $this->seedHousehold($households, $users, [[$userId, 'Ada']]);
        $this->createProfile($profiles, $userId, 7);
        $this->seedSnapshot($snapshots, $userId, new DateTimeImmutable('2026-11-14 10:00:00'));

        $view = $this->useCase($households, $profiles, $snapshots, $users)->handle($userId, $this->now);

        $this->assertNotNull($view);
        $this->assertCount(1, $view->members);
        $this->assertSame(MemberSnapshotReadiness::Stale, $view->members[0]->readiness);
    }

    public function test_it_reports_a_member_without_a_profile(): void
    {
        $snapshots = new InMemoryBodySnapshotRepository;
        $households = new InMemoryHouseholdRepository;
        $users = new InMemoryUserDirectory;
        $userId = new UserId(1);
        $this->seedHousehold($households, $users, [[$userId, 'Ada']]);
        $this->seedSnapshot($snapshots, $userId, new DateTimeImmutable('2026-11-20 10:00:00'));

        $view = $this->useCase($households, new InMemoryProfileRepository, $snapshots, $users)
            ->handle($userId, $this->now);

        $this->assertNotNull($view);
        $this->assertCount(1, $view->members);
        $this->assertSame(MemberSnapshotReadiness::MissingProfile, $view->members[0]->readiness);
    }

    public function test_it_reports_a_member_without_a_snapshot(): void
    {
        $profiles = new InMemoryProfileRepository;
        $households = new InMemoryHouseholdRepository;
        $users = new InMemoryUserDirectory;
        $userId = new UserId(1);
        $this->seedHousehold($households, $users, [[$userId, 'Ada']]);
        $this->createProfile($profiles, $userId, 7);

        $view = $this->useCase($households, $profiles, new InMemoryBodySnapshotRepository, $users)
            ->handle($userId, $this->now);

        $this->assertNotNull($view);
        $this->assertCount(1, $view->members);
        $this->assertSame(MemberSnapshotReadiness::MissingSnapshot, $view->members[0]->readiness);
    }

    public function test_it_reports_every_member_of_the_household(): void
    {
        $profiles = new InMemoryProfileRepository;
        $snapshots = new InMemoryBodySnapshotRepository;
        $households = new InMemoryHouseholdRepository;
        $users = new InMemoryUserDirectory;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $this->seedHousehold($households, $users, [[$ownerId, 'Ada'], [$memberId, 'Bob']]);
        $this->createProfile($profiles, $ownerId, 14);
        $this->seedSnapshot($snapshots, $ownerId, new DateTimeImmutable('2026-11-14 10:00:00'));

        $view = $this->useCase($households, $profiles, $snapshots, $users)->handle($memberId, $this->now);

        $this->assertNotNull($view);
        $this->assertCount(2, $view->members);
        $this->assertSame('Ada', $view->members[0]->name);
        $this->assertSame(MemberSnapshotReadiness::Current, $view->members[0]->readiness);
        $this->assertSame('Bob', $view->members[1]->name);
        $this->assertSame(MemberSnapshotReadiness::MissingProfile, $view->members[1]->readiness);
    }

    private function useCase(
        ?InMemoryHouseholdRepository $households = null,
        ?InMemoryProfileRepository $profiles = null,
        ?InMemoryBodySnapshotRepository $snapshots = null,
        ?InMemoryUserDirectory $users = null,
    ): ShowPlanWindowReadiness {
        return new ShowPlanWindowReadiness(
            $households ?? new InMemoryHouseholdRepository,
            $profiles ?? new InMemoryProfileRepository,
            $snapshots ?? new InMemoryBodySnapshotRepository,
            $users ?? new InMemoryUserDirectory,
        );
    }

    /**
     * @param  list<array{UserId, string}>  $people
     */
    private function seedHousehold(
        InMemoryHouseholdRepository $households,
        InMemoryUserDirectory $users,
        array $people,
    ): void {
        [$ownerId, $ownerName] = $people[0];
        $users->add(new UserRecord($ownerId, $ownerName, 'owner@example.com'));
        $household = Household::create(new HouseholdName('Casa Ada'), $ownerId);

        foreach (array_slice($people, 1) as [$userId, $name]) {
            $users->add(new UserRecord($userId, $name, strtolower($name).'@example.com'));
            $household = $household->addMember($userId);
        }

        $households->save($household);
    }

    private function createProfile(InMemoryProfileRepository $profiles, UserId $userId, int $cadence): void
    {
        (new CreateProfile($profiles))->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            $cadence,
        );
    }

    private function seedSnapshot(
        InMemoryBodySnapshotRepository $snapshots,
        UserId $userId,
        DateTimeImmutable $recordedAt,
    ): void {
        $weight = new Weight(80.0);

        $snapshots->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            SnapshotOrigin::Manual,
            $recordedAt,
        ));
    }
}
