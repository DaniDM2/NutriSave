<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\ShowActiveDietPlan;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class ShowActiveDietPlanTest extends TestCase
{
    private InMemoryHouseholdRepository $households;

    private InMemoryDietPlanRepository $plans;

    protected function setUp(): void
    {
        $this->households = new InMemoryHouseholdRepository;
        $this->plans = new InMemoryDietPlanRepository;
    }

    public function test_it_returns_null_when_the_member_has_no_household(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Otra casa'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'aa', '2026-12-16 10:00:00');

        $view = $this->useCase()->handle(new UserId(9), new DateTimeImmutable('2026-12-20 10:00:00'));

        $this->assertNull($view);
    }

    public function test_it_returns_null_when_the_household_has_no_ready_plan(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Pending, 'bb', '2026-12-16 10:00:00');

        $view = $this->useCase()->handle($owner, new DateTimeImmutable('2026-12-20 10:00:00'));

        $this->assertNull($view);
    }

    public function test_it_returns_the_latest_ready_plan_while_it_covers_now(): void
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $household = $this->households->save(
            Household::create(new HouseholdName('Casa Ada'), $owner)->addMember($member),
        );
        $this->assertNotNull($household->id);
        $ready = $this->savePlan($household->id, DietPlanStatus::Ready, 'cc', '2026-12-16 10:00:00');
        $this->savePlan($household->id, DietPlanStatus::Pending, 'dd', '2026-12-18 10:00:00');
        $other = $this->households->save(Household::create(new HouseholdName('Otra casa'), new UserId(3)));
        $this->assertNotNull($other->id);
        $this->savePlan($other->id, DietPlanStatus::Ready, 'ee', '2026-12-18 10:00:00');

        $view = $this->useCase()->handle($member, new DateTimeImmutable('2026-12-20 10:00:00'));

        $this->assertNotNull($view);
        $this->assertNotNull($ready->id);
        $this->assertSame($ready->id->value, $view->id->value);
        $this->assertSame('2026-12-16 10:00:00', $view->generatedAt->format('Y-m-d H:i:s'));
        $this->assertSame(7, $view->durationDays);
    }

    public function test_it_returns_the_plan_until_the_instant_the_duration_elapses(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $ready = $this->savePlan($household->id, DietPlanStatus::Ready, 'ff', '2026-12-16 10:00:00');

        $view = $this->useCase()->handle($owner, new DateTimeImmutable('2026-12-23 09:59:59'));

        $this->assertNotNull($view);
        $this->assertNotNull($ready->id);
        $this->assertSame($ready->id->value, $view->id->value);
    }

    public function test_it_returns_null_when_the_latest_ready_plan_has_passed_its_duration(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'ab', '2026-12-16 10:00:00');

        $view = $this->useCase()->handle($owner, new DateTimeImmutable('2026-12-23 10:00:00'));

        $this->assertNull($view);
    }

    public function test_it_returns_null_when_a_newer_ready_plan_has_expired_even_if_an_older_one_still_covers_now(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'ac', '2026-12-01 10:00:00', 28);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'ad', '2026-12-16 10:00:00', 7);

        $view = $this->useCase()->handle($owner, new DateTimeImmutable('2026-12-23 10:00:00'));

        $this->assertNull($view);
    }

    public function test_it_returns_null_when_the_latest_ready_plan_has_no_generated_at(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $plan = (new DietPlan(
            $household->id,
            new InputHash(str_repeat('ae', 32)),
            7,
            [Weekday::Monday],
            DietPlanStatus::Ready,
            '{}',
            null,
            [],
        ))->withId(new DietPlanId(4));

        $view = (new ShowActiveDietPlan($this->households, $this->plansWithoutGeneratedAt($plan)))
            ->handle($owner, new DateTimeImmutable('2026-12-20 10:00:00'));

        $this->assertNull($view);
    }

    private function useCase(): ShowActiveDietPlan
    {
        return new ShowActiveDietPlan($this->households, $this->plans);
    }

    private function savePlan(
        HouseholdId $householdId,
        DietPlanStatus $status,
        string $hashByte,
        string $generatedAt,
        int $durationDays = 7,
    ): DietPlan {
        return $this->plans->save(new DietPlan(
            $householdId,
            new InputHash(str_repeat($hashByte, 32)),
            $durationDays,
            [Weekday::Monday],
            $status,
            $status === DietPlanStatus::Pending ? null : '{}',
            null,
            [],
            generatedAt: new DateTimeImmutable($generatedAt),
        ));
    }

    private function plansWithoutGeneratedAt(DietPlan $plan): DietPlanRepository
    {
        return new class($plan) implements DietPlanRepository
        {
            public function __construct(private DietPlan $plan) {}

            public function save(DietPlan $plan): DietPlan
            {
                return $plan;
            }

            public function findById(DietPlanId $id): ?DietPlan
            {
                return $this->plan;
            }

            public function findByHouseholdAndHash(HouseholdId $householdId, InputHash $hash): ?DietPlan
            {
                return null;
            }

            public function findLatestReadyByHousehold(HouseholdId $householdId): ?DietPlan
            {
                return $this->plan;
            }

            public function findByHousehold(HouseholdId $householdId): array
            {
                return [$this->plan];
            }
        };
    }
}
