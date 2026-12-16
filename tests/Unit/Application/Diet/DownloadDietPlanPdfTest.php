<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\DownloadDietPlanPdf;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\DietPlanPdfMissing;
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

class DownloadDietPlanPdfTest extends TestCase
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

    public function test_it_returns_the_stored_file_for_a_household_member(): void
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $plan = $this->seed($owner, $member);
        $this->files->put('diet-plans/1/1.pdf', '%PDF-stored');

        $first = $this->useCase()->handle($member, $plan->id ?? new DietPlanId(1));
        $second = $this->useCase()->handle($owner, $plan->id ?? new DietPlanId(1));

        $this->assertSame('nutrisave-dieta-1.pdf', $first->filename);
        $this->assertSame('%PDF-stored', $first->binary);
        $this->assertSame($first->binary, $second->binary);
    }

    public function test_it_rejects_an_unknown_plan(): void
    {
        $this->expectException(DietPlanNotFound::class);

        $this->useCase()->handle(new UserId(1), new DietPlanId(9));
    }

    public function test_it_rejects_someone_outside_the_household(): void
    {
        $plan = $this->seed(new UserId(1), null);
        $this->files->put('diet-plans/1/1.pdf', '%PDF-stored');

        $this->expectException(NotHouseholdMember::class);

        $this->useCase()->handle(new UserId(3), $plan->id ?? new DietPlanId(1));
    }

    public function test_it_rejects_a_plan_whose_file_is_not_stored(): void
    {
        $owner = new UserId(1);
        $plan = $this->seed($owner, null);

        $this->expectException(DietPlanPdfMissing::class);

        $this->useCase()->handle($owner, $plan->id ?? new DietPlanId(1));
    }

    private function useCase(): DownloadDietPlanPdf
    {
        return new DownloadDietPlanPdf($this->plans, $this->households, $this->files);
    }

    private function seed(UserId $owner, ?UserId $member): DietPlan
    {
        $household = Household::create(new HouseholdName('Casa Ada'), $owner);

        if ($member !== null) {
            $household = $household->addMember($member);
        }

        $household = $this->households->save($household);
        $this->assertNotNull($household->id);

        return $this->plans->save(new DietPlan(
            $household->id,
            new InputHash(str_repeat('ab', 32)),
            7,
            [Weekday::Monday],
            DietPlanStatus::Ready,
            '{}',
            'diet-plans/1/1.pdf',
            [],
        ));
    }
}
