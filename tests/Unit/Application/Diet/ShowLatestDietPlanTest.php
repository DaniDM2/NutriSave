<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\DietPlanTable;
use App\Application\Diet\ShowLatestDietPlan;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryUserDirectory;

class ShowLatestDietPlanTest extends TestCase
{
    private InMemoryHouseholdRepository $households;

    private InMemoryDietPlanRepository $plans;

    private InMemoryUserDirectory $users;

    private InMemoryDietPlanPdfStore $files;

    protected function setUp(): void
    {
        $this->households = new InMemoryHouseholdRepository;
        $this->plans = new InMemoryDietPlanRepository;
        $this->users = new InMemoryUserDirectory;
        $this->files = new InMemoryDietPlanPdfStore;
    }

    public function test_it_returns_null_when_the_member_has_no_household(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Otra casa'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'aa', '2026-12-20 10:00:00', 'diet-plans/other.pdf', []);
        $this->files->put('diet-plans/other.pdf', '%PDF-stored');

        $view = $this->useCase()->handle(new UserId(9));

        $this->assertNull($view);
    }

    public function test_it_returns_null_when_the_household_has_no_ready_plan(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Pending, 'bb', '2026-12-16 10:00:00', null, []);

        $view = $this->useCase()->handle($owner);

        $this->assertNull($view);
    }

    public function test_it_returns_the_latest_ready_plan_with_date_and_weeks(): void
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $household = $this->households->save(
            Household::create(new HouseholdName('Casa Ada'), $owner)->addMember($member),
        );
        $this->assertNotNull($household->id);
        $this->users->add(new UserRecord($owner, 'Ada', 'ada@example.com'));
        $this->users->add(new UserRecord($member, 'Bob', 'bob@example.com'));
        $ready = $this->savePlan(
            $household->id,
            DietPlanStatus::Ready,
            'cc',
            '2026-12-01 10:00:00',
            'diet-plans/1/ready.pdf',
            [
                new DietPlanServing(0, 'Lunes', MealSlot::Breakfast, new FoodName('Avena'), $member, new Grams(40)),
                new DietPlanServing(0, 'Lunes', MealSlot::Breakfast, new FoodName('Avena'), $owner, new Grams(60)),
            ],
        );
        $this->files->put('diet-plans/1/ready.pdf', '%PDF-stored');
        $this->savePlan($household->id, DietPlanStatus::Pending, 'dd', '2026-12-16 10:00:00', null, []);
        $other = $this->households->save(Household::create(new HouseholdName('Otra casa'), new UserId(3)));
        $this->assertNotNull($other->id);
        $this->savePlan($other->id, DietPlanStatus::Ready, 'ee', '2026-12-20 10:00:00', 'diet-plans/other.pdf', []);

        $view = $this->useCase()->handle($member);

        $this->assertNotNull($view);
        $this->assertNotNull($ready->id);
        $this->assertSame($ready->id->value, $view->id->value);
        $this->assertSame('2026-12-01 10:00:00', $view->generatedAt?->format('Y-m-d H:i:s'));
        $this->assertTrue($view->downloadable);
        $this->assertInstanceOf(DietPlanTable::class, $view->table);
        $this->assertCount(1, $view->table->weeks);
        $this->assertNull($view->table->weeks[0]->title);
        $this->assertSame(['Lunes'], $view->table->weeks[0]->days);
        $breakfast = $view->table->weeks[0]->meals[0];
        $this->assertSame('Desayuno', $breakfast->label);
        $this->assertSame('Avena', $breakfast->cells[0][0]->name);
        $this->assertSame(['Ada · 60 g', 'Bob · 40 g'], $breakfast->cells[0][0]->portions);
    }

    public function test_it_is_downloadable_only_when_the_pdf_file_exists(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->users->add(new UserRecord($owner, 'Ada', 'ada@example.com'));
        $missing = $this->savePlan(
            $household->id,
            DietPlanStatus::Ready,
            'ff',
            '2026-12-10 10:00:00',
            'diet-plans/1/missing.pdf',
            [
                new DietPlanServing(0, 'Lunes', MealSlot::Lunch, new FoodName('Arroz'), $owner, new Grams(180)),
            ],
        );

        $withoutFile = $this->useCase()->handle($owner);

        $this->assertNotNull($withoutFile);
        $this->assertNotNull($missing->id);
        $this->assertSame($missing->id->value, $withoutFile->id->value);
        $this->assertFalse($withoutFile->downloadable);

        $this->files->put('diet-plans/1/missing.pdf', '%PDF-stored');
        $withFile = $this->useCase()->handle($owner);

        $this->assertTrue($withFile?->downloadable);
    }

    public function test_it_is_not_downloadable_when_the_ready_plan_has_no_pdf_path(): void
    {
        $owner = new UserId(1);
        $household = $this->households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $this->savePlan($household->id, DietPlanStatus::Ready, 'ab', '2026-12-10 10:00:00', null, [
            new DietPlanServing(0, 'Lunes', MealSlot::Dinner, new FoodName('Pollo'), $owner, new Grams(150)),
        ]);

        $view = $this->useCase()->handle($owner);

        $this->assertNotNull($view);
        $this->assertFalse($view->downloadable);
        $this->assertSame('2026-12-10 10:00:00', $view->generatedAt?->format('Y-m-d H:i:s'));
    }

    private function useCase(): ShowLatestDietPlan
    {
        return new ShowLatestDietPlan($this->households, $this->plans, $this->users, $this->files);
    }

    /**
     * @param  list<DietPlanServing>  $servings
     */
    private function savePlan(
        HouseholdId $householdId,
        DietPlanStatus $status,
        string $hashByte,
        string $generatedAt,
        ?string $pdfPath,
        array $servings,
    ): DietPlan {
        return $this->plans->save(new DietPlan(
            $householdId,
            new InputHash(str_repeat($hashByte, 32)),
            7,
            [Weekday::Monday],
            $status,
            $status === DietPlanStatus::Pending ? null : '{}',
            $pdfPath,
            $servings,
            generatedAt: new DateTimeImmutable($generatedAt),
        ));
    }
}
