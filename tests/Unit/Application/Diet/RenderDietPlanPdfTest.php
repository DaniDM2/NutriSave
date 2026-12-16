<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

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
    public function test_it_builds_a_table_per_day_with_a_column_per_member(): void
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
        $this->assertSame(['Ada', 'Bob'], array_column($pdf->data['members'], 'name'));
        $this->assertSame('Lunes', $pdf->data['days'][0]['label']);
        $this->assertSame('Desayuno', $pdf->data['days'][0]['meals'][0]['label']);
        $this->assertSame('Avena', $pdf->data['days'][0]['meals'][0]['rows'][0]['food']);
        $this->assertSame([60, 40], $pdf->data['days'][0]['meals'][0]['rows'][0]['grams']);
        $this->assertSame('Cena', $pdf->data['days'][0]['meals'][1]['label']);
        $this->assertSame([180, 150], $pdf->data['days'][0]['meals'][1]['rows'][0]['grams']);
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
