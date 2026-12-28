<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\ShowPendingDietPlan;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class ShowPendingDietPlanTest extends TestCase
{
    private InMemoryHouseholdRepository $households;

    private InMemoryDietPlanRepository $plans;

    private InMemoryDietPlanPdfStore $files;

    protected function setUp(): void
    {
        $this->households = new InMemoryHouseholdRepository;
        $this->plans = new InMemoryDietPlanRepository;
        $this->files = new InMemoryDietPlanPdfStore;
    }

    public function test_it_returns_null_when_the_member_has_no_household(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Otra casa'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Pending, 'aa');

        $progress = $this->useCase()->handle(new UserId(9));

        $this->assertNull($progress);
    }

    public function test_it_returns_null_when_the_household_has_no_pending_plan(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);

        $progress = $this->useCase()->handle($owner);

        $this->assertNull($progress);
    }

    public function test_it_returns_the_pending_plan_of_the_household(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $plan = $this->savePlan($household->id, DietPlanStatus::Pending, 'aa');

        $progress = $this->useCase()->handle($owner);

        $this->assertNotNull($progress);
        $this->assertSame($plan->id?->value, $progress->id->value);
        $this->assertSame(DietPlanStatus::Pending, $progress->status);
        $this->assertFalse($progress->downloadable);
    }

    public function test_it_ignores_ready_and_failed_plans(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'aa', 'diet-plans/1/1.pdf');
        $this->savePlan($household->id, DietPlanStatus::Failed, 'bb');

        $progress = $this->useCase()->handle($owner);

        $this->assertNull($progress);
    }

    public function test_it_does_not_see_a_pending_plan_from_another_household(): void
    {
        $owner = new UserId(1);
        $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $other = new UserId(2);
        $otherHousehold = $this->households->save(Household::create(new HouseholdName('Otra casa'), $other));
        $this->assertNotNull($otherHousehold->id);
        $this->savePlan($otherHousehold->id, DietPlanStatus::Pending, 'cc');

        $progress = $this->useCase()->handle($owner);

        $this->assertNull($progress);
    }

    public function test_it_returns_the_pending_plan_with_the_highest_id(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Pending, 'aa');
        $latest = $this->savePlan($household->id, DietPlanStatus::Pending, 'bb');

        $progress = $this->useCase()->handle($owner);

        $this->assertNotNull($progress);
        $this->assertSame($latest->id?->value, $progress->id->value);
    }

    private function useCase(): ShowPendingDietPlan
    {
        return new ShowPendingDietPlan($this->households, $this->plans, $this->files);
    }

    private function savePlan(
        HouseholdId $householdId,
        DietPlanStatus $status,
        string $hashByte,
        ?string $pdfPath = null,
    ): DietPlan {
        return $this->plans->save(new DietPlan(
            $householdId,
            new InputHash(str_repeat($hashByte, 32)),
            7,
            [Weekday::Monday],
            $status,
            $status === DietPlanStatus::Pending ? null : '{}',
            $pdfPath,
            [],
        ));
    }
}
