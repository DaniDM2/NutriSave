<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\CollectDietPlanInputs;
use App\Application\Diet\GenerateDietPlan;
use App\Application\Diet\RequestDietPlan;
use App\Application\Profile\CreateProfile;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\AllergenInMenu;
use App\Domain\Diet\Exceptions\DietPlanInputsChanged;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\Exceptions\MissingMemberPortion;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\MemberPortion;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryProfileRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;

class GenerateDietPlanTest extends TestCase
{
    private DateTimeImmutable $now;

    private InMemoryHouseholdRepository $households;

    private InMemoryProfileRepository $profiles;

    private InMemoryBodySnapshotRepository $snapshots;

    private InMemoryFoodPreferenceRepository $preferences;

    private InMemoryDietPlanRepository $plans;

    private InMemoryProgressAnalysisRepository $analyses;

    private FakeAiAgent $agent;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-11-24 10:00:00');
        $this->households = new InMemoryHouseholdRepository;
        $this->profiles = new InMemoryProfileRepository;
        $this->snapshots = new InMemoryBodySnapshotRepository;
        $this->preferences = new InMemoryFoodPreferenceRepository;
        $this->plans = new InMemoryDietPlanRepository;
        $this->analyses = new InMemoryProgressAnalysisRepository;
        $this->agent = new FakeAiAgent;
    }

    public function test_it_stores_the_menu_without_calling_gemini_again_for_the_same_plan(): void
    {
        [$owner, $member] = $this->seedReadyHousehold();
        $this->agent = new FakeAiAgent(structuredOutput: $this->menu($owner, $member, 'Avena'));
        $ticket = $this->request()->handle($owner, 7, ['mon', 'wed'], $this->now);

        $ready = $this->generate()->handle($ticket->id, $this->now);
        $again = $this->generate()->handle($ticket->id, $this->now);

        $this->assertSame(DietPlanStatus::Ready, $ready->status);
        $this->assertNull($ready->pdfPath);
        $this->assertNotNull($ready->menuJson);
        $this->assertStringContainsString('Avena', $ready->menuJson);
        $this->assertCount(4, $ready->servings);
        $this->assertSame(60, $ready->servings[0]->grams->value);
        $this->assertSame(40, $ready->servings[1]->grams->value);
        $this->assertSame($owner->value, $ready->servings[0]->memberId->value);
        $this->assertSame(DietPlanStatus::Ready, $again->status);
        $this->assertSame(1, $this->agent->composeDietPlanCalls);
        $this->assertNotNull($this->agent->lastDietPrompt);
        $this->assertStringContainsString('Lunes', $this->agent->lastDietPrompt);
        $this->assertStringContainsString('Miércoles', $this->agent->lastDietPrompt);
        $this->assertStringContainsString((string) $member->value, $this->agent->lastDietPrompt);
        $this->assertStringContainsString('male', $this->agent->lastDietPrompt);
        $this->assertStringContainsString('objetivoKcal', $this->agent->lastDietPrompt);
    }

    public function test_it_includes_profile_previous_weigh_and_ready_analysis_in_the_prompt(): void
    {
        [$owner, $member] = $this->seedReadyHousehold();
        $previousWeight = new Weight(82.0);
        $this->snapshots->save(BodySnapshot::create(
            $owner,
            $previousWeight,
            BodyMassIndex::from(new Height(180), $previousWeight),
            new DateTimeImmutable('2026-11-13 10:00:00'),
        ));
        $latest = $this->snapshots->findLatestByUserId($owner);
        $this->assertNotNull($latest?->id);
        $this->analyses->save(new ProgressAnalysis(
            $owner,
            $latest->id,
            $this->snapshots->listByUserId($owner)[1]->id,
            'Bajaste de peso.',
            'Mantén las proteínas.',
            null,
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        ));
        $this->agent = new FakeAiAgent(structuredOutput: $this->menu($owner, $member, 'Avena'));
        $ticket = $this->request()->handle($owner, 7, ['mon', 'wed'], $this->now);

        $this->generate()->handle($ticket->id, $this->now);

        $this->assertNotNull($this->agent->lastDietPrompt);
        $this->assertStringContainsString('180', $this->agent->lastDietPrompt);
        $this->assertStringContainsString('82', $this->agent->lastDietPrompt);
        $this->assertStringContainsString('Bajaste de peso.', $this->agent->lastDietPrompt);
        $this->assertStringContainsString('Mantén las proteínas.', $this->agent->lastDietPrompt);
        $this->assertStringContainsString('objetivoKcal', $this->agent->lastDietPrompt);
    }

    public function test_it_keeps_the_plan_pending_when_gemini_does_not_answer(): void
    {
        [$owner] = $this->seedReadyHousehold();
        $this->agent->failComposeTimes = 1;
        $ticket = $this->request()->handle($owner, 7, ['mon'], $this->now);

        try {
            $this->generate()->handle($ticket->id, $this->now);
            $this->fail('A missing Gemini answer should surface.');
        } catch (AiStructuredOutputFailed) {
            $pending = $this->plans->findById($ticket->id);
            $this->assertNotNull($pending);
            $this->assertSame(DietPlanStatus::Pending, $pending->status);
            $this->assertSame(1, $this->agent->composeDietPlanCalls);
        }
    }

    public function test_it_rejects_an_allergen_and_marks_the_plan_failed(): void
    {
        [$owner, $member, $householdId] = $this->seedReadyHousehold();
        $this->preferences->addExclude(FoodExclude::create(
            $householdId,
            $owner,
            new FoodName('leche'),
            ExclusionReason::Allergy,
        ));
        $this->agent = new FakeAiAgent(structuredOutput: $this->menu($owner, $member, 'Leche desnatada'));
        $ticket = $this->request()->handle($owner, 7, ['mon', 'wed'], $this->now);

        try {
            $this->generate()->handle($ticket->id, $this->now);
            $this->fail('An allergen should reject the menu.');
        } catch (AllergenInMenu) {
            $failed = $this->plans->findById($ticket->id);
            $this->assertNotNull($failed);
            $this->assertSame(DietPlanStatus::Failed, $failed->status);
            $this->assertSame(1, $this->agent->composeDietPlanCalls);
        }
    }

    public function test_it_rejects_a_food_that_misses_a_member(): void
    {
        [$owner] = $this->seedReadyHousehold();
        $food = new DietFood('Avena', [new MemberPortion($owner->value, 40)]);
        $meal = new DietMeal(DietMeal::BREAKFAST, [$food]);
        $this->agent = new FakeAiAgent(structuredOutput: new DietMenu([
            new DietDay(0, 'Lunes', [$meal]),
            new DietDay(2, 'Miércoles', [$meal]),
        ]));
        $ticket = $this->request()->handle($owner, 7, ['mon', 'wed'], $this->now);

        $this->expectException(MissingMemberPortion::class);

        try {
            $this->generate()->handle($ticket->id, $this->now);
        } finally {
            $failed = $this->plans->findById($ticket->id);
            $this->assertNotNull($failed);
            $this->assertSame(DietPlanStatus::Failed, $failed->status);
        }
    }

    public function test_it_rejects_a_menu_that_does_not_match_the_window(): void
    {
        [$owner, $member] = $this->seedReadyHousehold();
        $this->agent = new FakeAiAgent(structuredOutput: new DietMenu([
            new DietDay(0, 'Martes', [
                new DietMeal(DietMeal::BREAKFAST, [
                    new DietFood('Avena', [
                        new MemberPortion($owner->value, 60),
                        new MemberPortion($member->value, 40),
                    ]),
                ]),
            ]),
        ]));
        $ticket = $this->request()->handle($owner, 7, ['mon', 'wed'], $this->now);

        $this->expectException(InvalidDietMenu::class);

        $this->generate()->handle($ticket->id, $this->now);
    }

    public function test_it_does_not_call_the_agent_when_the_inputs_changed(): void
    {
        [$owner] = $this->seedReadyHousehold();
        $ticket = $this->request()->handle($owner, 7, ['mon'], $this->now);
        $weight = new Weight(90.0);
        $this->snapshots->save(BodySnapshot::create(
            $owner,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            new DateTimeImmutable('2026-11-23 10:00:00'),
        ));

        try {
            $this->generate()->handle($ticket->id, $this->now);
            $this->fail('A changed snapshot should invalidate the pending plan.');
        } catch (DietPlanInputsChanged) {
            $failed = $this->plans->findById($ticket->id);
            $this->assertNotNull($failed);
            $this->assertSame(DietPlanStatus::Failed, $failed->status);
            $this->assertSame(0, $this->agent->composeDietPlanCalls);
        }
    }

    public function test_it_rejects_an_unknown_plan(): void
    {
        $this->expectException(DietPlanNotFound::class);

        $this->generate()->handle(new DietPlanId(1), $this->now);
    }

    private function request(): RequestDietPlan
    {
        return new RequestDietPlan($this->households, $this->collector(), $this->plans, $this->analyses, new InMemoryDietPlanPdfStore);
    }

    private function generate(): GenerateDietPlan
    {
        return new GenerateDietPlan(
            $this->plans,
            $this->households,
            $this->collector(),
            $this->agent,
        );
    }

    private function collector(): CollectDietPlanInputs
    {
        return new CollectDietPlanInputs($this->profiles, $this->snapshots, $this->preferences, $this->analyses);
    }

    /**
     * @return array{UserId, UserId, HouseholdId}
     */
    private function seedReadyHousehold(): array
    {
        $owner = new UserId(1);
        $member = new UserId(2);
        $household = $this->households->save(
            Household::create(new HouseholdName('Casa Ada'), $owner)->addMember($member),
        );
        $this->assertNotNull($household->id);

        foreach ([$owner, $member] as $userId) {
            (new CreateProfile($this->profiles))->handle(
                $userId,
                'male',
                '1996-11-21',
                180,
                'moderate',
                [],
                'maintain',
                14,
            );
            $weight = new Weight(80.0);
            $this->snapshots->save(BodySnapshot::create(
                $userId,
                $weight,
                BodyMassIndex::from(new Height(180), $weight),
                new DateTimeImmutable('2026-11-20 10:00:00'),
            ));
        }

        return [$owner, $member, $household->id];
    }

    private function menu(UserId $owner, UserId $member, string $food): DietMenu
    {
        $meal = new DietMeal(DietMeal::BREAKFAST, [
            new DietFood($food, [
                new MemberPortion($owner->value, 60),
                new MemberPortion($member->value, 40),
            ]),
        ]);

        return new DietMenu([
            new DietDay(0, 'Lunes', [$meal]),
            new DietDay(2, 'Miércoles', [$meal]),
        ]);
    }
}
