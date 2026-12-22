<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\ShowDietPlanProgress;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class ShowDietPlanProgressTest extends TestCase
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

    public function test_it_rejects_an_unknown_plan(): void
    {
        $this->expectException(DietPlanNotFound::class);

        $this->useCase()->handle(new UserId(1), new DietPlanId(1));
    }

    public function test_it_rejects_someone_outside_the_household(): void
    {
        $owner = new UserId(1);
        $plan = $this->seed($owner, DietPlanStatus::Pending, null);

        $this->expectException(NotHouseholdMember::class);

        $this->useCase()->handle(new UserId(2), $plan->id ?? new DietPlanId(1));
    }

    public function test_it_reports_a_pending_plan_as_not_downloadable(): void
    {
        $owner = new UserId(1);
        $plan = $this->seed($owner, DietPlanStatus::Pending, null);

        $progress = $this->useCase()->handle($owner, $plan->id ?? new DietPlanId(1));

        $this->assertSame(DietPlanStatus::Pending, $progress->status);
        $this->assertFalse($progress->downloadable);
    }

    public function test_it_reports_a_ready_plan_as_downloadable_only_when_the_file_exists(): void
    {
        $owner = new UserId(1);
        $missing = $this->seed($owner, DietPlanStatus::Ready, 'diet-plans/1/1.pdf');

        $withoutFile = $this->useCase()->handle($owner, $missing->id ?? new DietPlanId(1));

        $this->assertSame(DietPlanStatus::Ready, $withoutFile->status);
        $this->assertFalse($withoutFile->downloadable);

        $this->files->put('diet-plans/1/1.pdf', '%PDF-stored');
        $withFile = $this->useCase()->handle($owner, $missing->id ?? new DietPlanId(1));

        $this->assertTrue($withFile->downloadable);
    }

    private function useCase(): ShowDietPlanProgress
    {
        return new ShowDietPlanProgress($this->plans, $this->households, $this->files);
    }

    private function seed(UserId $owner, DietPlanStatus $status, ?string $pdfPath): DietPlan
    {
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);

        return $this->plans->save(new DietPlan(
            $household->id,
            new InputHash(str_repeat('ab', 32)),
            7,
            [Weekday::Monday],
            $status,
            $status === DietPlanStatus::Pending ? null : '{}',
            $pdfPath,
            [],
        ));
    }
}
