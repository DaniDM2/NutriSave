<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\DietPlanMealRow;
use App\Application\Diet\DietPlanTable;
use App\Application\Diet\RenderDietPlanPdf;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakePdfGenerator;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryUserDirectory;

class RenderDietPlanPdfTest extends TestCase
{
    public function test_it_builds_one_week_table_with_days_as_columns(): void
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $households = new InMemoryHouseholdRepository;
        $plans = new InMemoryDietPlanRepository;
        $users = new InMemoryUserDirectory;
        $pdf = new FakePdfGenerator;
        $household = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $owner)->addMember($member),
        );
        $this->assertNotNull($household->id);
        $users->add(new UserRecord($owner, 'Ada', 'ada@example.com'));
        $users->add(new UserRecord($member, 'Bob', 'bob@example.com'));
        $saved = $plans->save(new DietPlan(
            $household->id,
            new InputHash(str_repeat('a', 64)),
            7,
            [Weekday::Monday],
            DietPlanStatus::Ready,
            '{"days":[]}',
            null,
            [
                new DietPlanServing(0, 'Lunes', MealSlot::Dinner, new FoodName('Arroz'), $owner, new Grams(180)),
                new DietPlanServing(0, 'Lunes', MealSlot::Breakfast, new FoodName('Avena'), $member, new Grams(40)),
                new DietPlanServing(0, 'Lunes', MealSlot::Breakfast, new FoodName('Avena'), $owner, new Grams(60)),
                new DietPlanServing(0, 'Lunes', MealSlot::Dinner, new FoodName('Arroz'), $member, new Grams(150)),
            ],
        ));
        $this->assertNotNull($saved->id);

        $document = (new RenderDietPlanPdf($plans, $households, $users, $pdf))->handle($saved->id);

        $this->assertSame('pdf.diet-plan', $pdf->view);
        $this->assertSame('nutrisave-dieta-'.$saved->id->value.'.pdf', $document->filename);
        $this->assertSame('Casa Ada', $pdf->data['householdName']);
        $this->assertSame(7, $pdf->data['durationDays']);
        $table = $pdf->data['table'];
        $this->assertInstanceOf(DietPlanTable::class, $table);
        $this->assertCount(1, $table->weeks);
        $this->assertNull($table->weeks[0]->title);
        $this->assertSame(['Lunes'], $table->weeks[0]->days);
        $breakfast = $table->weeks[0]->meals[0];
        $this->assertSame('Desayuno', $breakfast->label);
        $this->assertSame('Avena', $breakfast->cells[0][0]->name);
        $this->assertSame(['Ada · 60 g', 'Bob · 40 g'], $breakfast->cells[0][0]->portions);
        $dinner = $table->weeks[0]->meals[1];
        $this->assertSame('Cena', $dinner->label);
        $this->assertSame('Arroz', $dinner->cells[0][0]->name);
        $this->assertSame(['Ada · 180 g', 'Bob · 150 g'], $dinner->cells[0][0]->portions);
    }

    public function test_it_splits_the_plan_into_one_table_per_week(): void
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $households = new InMemoryHouseholdRepository;
        $plans = new InMemoryDietPlanRepository;
        $users = new InMemoryUserDirectory;
        $pdf = new FakePdfGenerator;
        $household = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $owner)->addMember($member),
        );
        $this->assertNotNull($household->id);
        $users->add(new UserRecord($owner, 'Ada', 'ada@example.com'));
        $users->add(new UserRecord($member, 'Bob', 'bob@example.com'));
        $saved = $plans->save(new DietPlan(
            $household->id,
            new InputHash(str_repeat('c', 64)),
            14,
            [Weekday::Monday, Weekday::Tuesday, Weekday::Friday],
            DietPlanStatus::Ready,
            '{"days":[]}',
            null,
            [
                new DietPlanServing(11, 'Semana 2 · Viernes', MealSlot::Lunch, new FoodName('Lentejas'), $member, new Grams(200)),
                new DietPlanServing(0, 'Semana 1 · Lunes', MealSlot::Dinner, new FoodName('Arroz'), $owner, new Grams(180)),
                new DietPlanServing(1, 'Semana 1 · Martes', MealSlot::Dinner, new FoodName('Pollo'), $member, new Grams(120)),
                new DietPlanServing(1, 'Semana 1 · Martes', MealSlot::Dinner, new FoodName('Pollo'), $owner, new Grams(150)),
                new DietPlanServing(0, 'Semana 1 · Lunes', MealSlot::Breakfast, new FoodName('Avena'), $member, new Grams(40)),
                new DietPlanServing(0, 'Semana 1 · Lunes', MealSlot::Breakfast, new FoodName('Avena'), $owner, new Grams(60)),
                new DietPlanServing(7, 'Semana 2 · Lunes', MealSlot::Breakfast, new FoodName('Avena'), $owner, new Grams(50)),
            ],
        ));
        $this->assertNotNull($saved->id);

        (new RenderDietPlanPdf($plans, $households, $users, $pdf))->handle($saved->id);

        $table = $pdf->data['table'];
        $this->assertInstanceOf(DietPlanTable::class, $table);
        $this->assertCount(2, $table->weeks);
        $this->assertSame('Semana 1', $table->weeks[0]->title);
        $this->assertSame(['Lunes', 'Martes'], $table->weeks[0]->days);
        $this->assertSame(['Desayuno', 'Cena'], array_map(
            fn (DietPlanMealRow $meal): string => $meal->label,
            $table->weeks[0]->meals,
        ));
        $this->assertSame(['Ada · 60 g', 'Bob · 40 g'], $table->weeks[0]->meals[0]->cells[0][0]->portions);
        $this->assertSame([], $table->weeks[0]->meals[0]->cells[1]);
        $this->assertSame(['Ada · 180 g'], $table->weeks[0]->meals[1]->cells[0][0]->portions);
        $this->assertSame('Pollo', $table->weeks[0]->meals[1]->cells[1][0]->name);
        $this->assertSame(['Ada · 150 g', 'Bob · 120 g'], $table->weeks[0]->meals[1]->cells[1][0]->portions);
        $this->assertSame('Semana 2', $table->weeks[1]->title);
        $this->assertSame(['Lunes', 'Viernes'], $table->weeks[1]->days);
        $this->assertSame(['Desayuno', 'Comida'], array_map(
            fn (DietPlanMealRow $meal): string => $meal->label,
            $table->weeks[1]->meals,
        ));
        $this->assertSame(['Ada · 50 g'], $table->weeks[1]->meals[0]->cells[0][0]->portions);
        $this->assertSame([], $table->weeks[1]->meals[0]->cells[1]);
        $this->assertSame([], $table->weeks[1]->meals[1]->cells[0]);
        $this->assertSame('Lentejas', $table->weeks[1]->meals[1]->cells[1][0]->name);
        $this->assertSame(['Bob · 200 g'], $table->weeks[1]->meals[1]->cells[1][0]->portions);
    }

    public function test_it_rejects_a_plan_without_servings(): void
    {
        $owner = new UserId(1);
        $households = new InMemoryHouseholdRepository;
        $plans = new InMemoryDietPlanRepository;
        $household = $households->save(Household::create(new HouseholdName('Casa Ada'), $owner));
        $this->assertNotNull($household->id);
        $saved = $plans->save(new DietPlan(
            $household->id,
            new InputHash(str_repeat('b', 64)),
            7,
            [Weekday::Monday],
            DietPlanStatus::Pending,
            null,
            null,
            [],
        ));
        $this->assertNotNull($saved->id);

        $this->expectException(InvalidDietMenu::class);

        (new RenderDietPlanPdf(
            $plans,
            $households,
            new InMemoryUserDirectory,
            new FakePdfGenerator,
        ))->handle($saved->id);
    }

    public function test_it_rejects_an_unknown_plan(): void
    {
        $this->expectException(DietPlanNotFound::class);

        (new RenderDietPlanPdf(
            new InMemoryDietPlanRepository,
            new InMemoryHouseholdRepository,
            new InMemoryUserDirectory,
            new FakePdfGenerator,
        ))->handle(new DietPlanId(1));
    }
}
