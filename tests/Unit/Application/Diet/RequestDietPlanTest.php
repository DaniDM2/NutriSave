<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\CollectDietPlanInputs;
use App\Application\Diet\RequestDietPlan;
use App\Application\Profile\CreateProfile;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\InvalidDuration;
use App\Domain\Diet\Exceptions\InvalidWeekdays;
use App\Domain\Diet\Exceptions\MemberProfileMissing;
use App\Domain\Diet\Exceptions\MemberSnapshotExpired;
use App\Domain\Diet\Exceptions\MemberSnapshotMissing;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\Exceptions\ProgressAnalysisPending;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryProfileRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;

class RequestDietPlanTest extends TestCase
{
    private DateTimeImmutable $now;

    private InMemoryHouseholdRepository $households;

    private InMemoryProfileRepository $profiles;

    private InMemoryBodySnapshotRepository $snapshots;

    private InMemoryDietPlanRepository $plans;

    private InMemoryDietPlanPdfStore $files;

    private InMemoryProgressAnalysisRepository $analyses;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-11-24 10:00:00');
        $this->households = new InMemoryHouseholdRepository;
        $this->profiles = new InMemoryProfileRepository;
        $this->snapshots = new InMemoryBodySnapshotRepository;
        $this->plans = new InMemoryDietPlanRepository;
        $this->files = new InMemoryDietPlanPdfStore;
        $this->analyses = new InMemoryProgressAnalysisRepository;
    }

    public function test_it_rejects_a_user_without_a_household(): void
    {
        $this->expectException(NotHouseholdMember::class);

        $this->useCase()->handle(new UserId(1), 7, ['mon'], $this->now);
    }

    public function test_it_rejects_a_member_without_a_profile(): void
    {
        $owner = new UserId(1);
        $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));

        $this->expectException(MemberProfileMissing::class);

        $this->useCase()->handle($owner, 7, ['mon'], $this->now);
    }

    public function test_it_rejects_a_member_without_a_snapshot(): void
    {
        $owner = new UserId(1);
        $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->createProfile($owner);

        $this->expectException(MemberSnapshotMissing::class);

        $this->useCase()->handle($owner, 7, ['mon'], $this->now);
    }

    public function test_it_rejects_a_stale_snapshot(): void
    {
        $owner = new UserId(1);
        $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->createProfile($owner, 7);
        $this->seedSnapshot($owner, new DateTimeImmutable('2026-11-14 10:00:00'));

        $this->expectException(MemberSnapshotExpired::class);

        $this->useCase()->handle($owner, 7, ['mon'], $this->now);
    }

    public function test_it_creates_a_pending_plan_and_returns_the_cached_one_when_the_hash_matches(): void
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $this->seedReadyHousehold($owner, $member);

        $first = $this->useCase()->handle($member, 7, ['mon', 'wed'], $this->now);
        $second = $this->useCase()->handle($owner, 7, ['wed', 'mon'], $this->now);
        $stored = $this->plans->findById($first->id);

        $this->assertTrue($first->created);
        $this->assertSame(DietPlanStatus::Pending, $first->status);
        $this->assertFalse($second->created);
        $this->assertSame($first->id->value, $second->id->value);
        $this->assertSame(1, $this->plans->count());
        $this->assertNotNull($stored);
        $this->assertNull($stored->menuJson);
        $this->assertSame([], $stored->servings);
    }

    public function test_it_reopens_a_failed_plan_with_the_same_hash(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);
        $useCase = $this->useCase();
        $created = $useCase->handle($owner, 7, ['mon'], $this->now);
        $pending = $this->plans->findById($created->id);
        $this->assertNotNull($pending);
        $this->plans->save(new DietPlan(
            $pending->householdId,
            $pending->inputHash,
            $pending->durationDays,
            $pending->weekdays,
            DietPlanStatus::Failed,
            null,
            null,
            [],
            $pending->id,
        ));

        $again = $useCase->handle($owner, 7, ['mon'], $this->now);

        $this->assertTrue($again->created);
        $this->assertSame(DietPlanStatus::Pending, $again->status);
        $this->assertSame($created->id->value, $again->id->value);
        $this->assertSame(1, $this->plans->count());
    }

    public function test_it_rejects_an_unknown_weekday(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);

        $this->expectException(InvalidWeekdays::class);

        $this->useCase()->handle($owner, 7, ['foo'], $this->now);
    }

    public function test_it_rejects_a_window_that_contains_no_meal_days(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);

        $this->expectException(InvalidWeekdays::class);

        $this->useCase()->handle($owner, 1, ['fri'], $this->now);
    }

    public function test_it_rejects_a_duration_above_twenty_eight(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);

        $this->expectException(InvalidDuration::class);

        $this->useCase()->handle($owner, 29, ['mon'], $this->now);
    }

    public function test_it_lets_the_first_household_plan_proceed_without_an_analysis(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);

        $ticket = $this->useCase()->handle($owner, 7, ['mon'], $this->now);

        $this->assertTrue($ticket->created);
        $this->assertSame(DietPlanStatus::Pending, $ticket->status);
    }

    public function test_it_waits_for_the_latest_analysis_when_the_household_already_has_a_ready_plan(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);
        $first = $this->useCase()->handle($owner, 7, ['mon'], $this->now);
        $pending = $this->plans->findById($first->id);
        $this->assertNotNull($pending);
        $this->plans->save(new DietPlan(
            $pending->householdId,
            $pending->inputHash,
            $pending->durationDays,
            $pending->weekdays,
            DietPlanStatus::Ready,
            '{}',
            null,
            [],
            $pending->id,
        ));
        $latest = $this->seedSnapshot($owner, new DateTimeImmutable('2026-11-23 10:00:00'));

        try {
            $this->useCase()->handle($owner, 7, ['mon'], $this->now);
            $this->fail('A later plan should wait for the latest analysis.');
        } catch (ProgressAnalysisPending) {
            $this->assertSame(1, $this->plans->count());
        }

        $this->saveAnalysis($owner, $latest, ProgressAnalysisStatus::Ready);

        $again = $this->useCase()->handle($owner, 7, ['mon'], $this->now);

        $this->assertTrue($again->created);
        $this->assertSame(DietPlanStatus::Pending, $again->status);
        $this->assertSame(2, $this->plans->count());
    }

    public function test_it_returns_a_ready_plan_without_enqueueing_when_the_pdf_exists(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);
        $first = $this->useCase()->handle($owner, 7, ['mon'], $this->now);
        $pending = $this->plans->findById($first->id);
        $this->assertNotNull($pending);
        $path = 'diet-plans/'.$pending->householdId->value.'/'.$first->id->value.'.pdf';
        $this->plans->save(new DietPlan(
            $pending->householdId,
            $pending->inputHash,
            $pending->durationDays,
            $pending->weekdays,
            DietPlanStatus::Ready,
            '{}',
            $path,
            [],
            $pending->id,
        ));
        $this->files->put($path, '%PDF-stored');

        $again = $this->useCase()->handle($owner, 7, ['mon'], $this->now);

        $this->assertFalse($again->created);
        $this->assertSame(DietPlanStatus::Ready, $again->status);
        $this->assertSame($first->id->value, $again->id->value);
        $this->assertSame(1, $this->plans->count());
    }

    public function test_it_reenqueues_a_ready_plan_when_the_pdf_is_missing(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);
        $first = $this->useCase()->handle($owner, 7, ['mon'], $this->now);
        $pending = $this->plans->findById($first->id);
        $this->assertNotNull($pending);
        $this->plans->save(new DietPlan(
            $pending->householdId,
            $pending->inputHash,
            $pending->durationDays,
            $pending->weekdays,
            DietPlanStatus::Ready,
            '{}',
            'diet-plans/'.$pending->householdId->value.'/'.$first->id->value.'.pdf',
            [],
            $pending->id,
        ));

        $again = $this->useCase()->handle($owner, 7, ['mon'], $this->now);

        $this->assertTrue($again->created);
        $this->assertSame(DietPlanStatus::Ready, $again->status);
        $this->assertSame($first->id->value, $again->id->value);
        $this->assertSame(1, $this->plans->count());
    }

    public function test_it_does_not_wait_when_the_latest_analysis_failed(): void
    {
        $owner = new UserId(1);
        $this->seedReadyHousehold($owner);
        $first = $this->useCase()->handle($owner, 7, ['mon'], $this->now);
        $pending = $this->plans->findById($first->id);
        $this->assertNotNull($pending);
        $this->plans->save(new DietPlan(
            $pending->householdId,
            $pending->inputHash,
            $pending->durationDays,
            $pending->weekdays,
            DietPlanStatus::Ready,
            '{}',
            null,
            [],
            $pending->id,
        ));
        $latest = $this->seedSnapshot($owner, new DateTimeImmutable('2026-11-23 10:00:00'));
        $this->saveAnalysis($owner, $latest, ProgressAnalysisStatus::Failed);

        $ticket = $this->useCase()->handle($owner, 7, ['mon'], $this->now);

        $this->assertTrue($ticket->created);
        $this->assertSame(2, $this->plans->count());
    }

    private function useCase(): RequestDietPlan
    {
        return new RequestDietPlan(
            $this->households,
            new CollectDietPlanInputs(
                $this->profiles,
                $this->snapshots,
                new InMemoryFoodPreferenceRepository,
                $this->analyses,
            ),
            $this->plans,
            $this->analyses,
            $this->files,
        );
    }

    private function seedReadyHousehold(UserId $owner, UserId ...$members): void
    {
        $household = Household::create(new HouseholdName('Casa Ada'), $owner);

        foreach ($members as $member) {
            $household = $household->addMember($member);
        }

        $this->households->save($household);
        $this->createProfile($owner);
        $this->seedSnapshot($owner, new DateTimeImmutable('2026-11-20 10:00:00'));

        foreach ($members as $member) {
            $this->createProfile($member);
            $this->seedSnapshot($member, new DateTimeImmutable('2026-11-20 10:00:00'));
        }
    }

    private function createProfile(UserId $userId, int $cadence = 14): void
    {
        (new CreateProfile($this->profiles))->handle(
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

    private function seedSnapshot(UserId $userId, DateTimeImmutable $recordedAt): BodySnapshot
    {
        $weight = new Weight(80.0);

        return $this->snapshots->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            $recordedAt,
        ));
    }

    private function saveAnalysis(UserId $userId, BodySnapshot $snapshot, ProgressAnalysisStatus $status): void
    {
        $this->assertNotNull($snapshot->id);

        $this->analyses->save(new ProgressAnalysis(
            $userId,
            $snapshot->id,
            null,
            $status === ProgressAnalysisStatus::Ready ? 'Peso estable.' : null,
            $status === ProgressAnalysisStatus::Ready ? 'Mantén el plan.' : null,
            null,
            null,
            null,
            null,
            $status,
        ));
    }
}
