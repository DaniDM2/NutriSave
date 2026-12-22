<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Application\Diet\CollectDietPlanInputs;
use App\Application\Diet\GenerateDietPlan;
use App\Application\Diet\RenderDietPlanPdf;
use App\Application\Diet\RequestDietPlan;
use App\Application\Profile\CreateProfile;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\AllergenInMenu;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\MemberPortion;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use App\Infrastructure\Queue\GenerateDietPlanJob;
use DateTimeImmutable;
use Illuminate\Container\Container;
use Illuminate\Queue\TimeoutExceededException;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;
use Tests\Fakes\FakePdfGenerator;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryProfileRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;
use Tests\Fakes\InMemoryUserDirectory;

class GenerateDietPlanJobTest extends TestCase
{
    public function test_it_generates_a_ready_plan_from_the_queued_id(): void
    {
        $now = new DateTimeImmutable;
        $owner = new UserId(1);
        [$plans, $agent, $generate, $render, $files, $ticketId] = $this->pendingPlan($owner, $now, 'Avena');

        (new GenerateDietPlanJob($ticketId))->handle($generate, $render, $plans, $files);

        $ready = $plans->findById(new DietPlanId($ticketId));
        $this->assertNotNull($ready);
        $this->assertNotNull($ready->pdfPath);
        $this->assertSame(DietPlanStatus::Ready, $ready->status);
        $this->assertSame(
            'diet-plans/'.$ready->householdId->value.'/'.$ticketId.'.pdf',
            $ready->pdfPath,
        );
        $this->assertSame('%PDF-fake', $files->files[$ready->pdfPath]);
        $this->assertSame(1, $agent->composeDietPlanCalls);

        (new GenerateDietPlanJob($ticketId))->handle($generate, $render, $plans, $files);

        $this->assertSame(1, $agent->composeDietPlanCalls);

        unset($files->files[$ready->pdfPath]);

        (new GenerateDietPlanJob($ticketId))->handle($generate, $render, $plans, $files);

        $this->assertSame(1, $agent->composeDietPlanCalls);
        $this->assertSame('%PDF-fake', $files->files[$ready->pdfPath]);
    }

    public function test_it_marks_a_pending_plan_failed_when_gemini_times_out(): void
    {
        $now = new DateTimeImmutable;
        $owner = new UserId(1);
        [$plans, $agent, , , , $ticketId, $request] = $this->pendingPlan($owner, $now, 'Avena');
        $job = new GenerateDietPlanJob($ticketId);

        $this->assertSame(3, $job->tries);
        $this->assertSame([15, 30], $job->backoff);
        $this->assertFalse($job->failOnTimeout);
        $this->timeOut($job, $plans);

        $failed = $plans->findById(new DietPlanId($ticketId));
        $this->assertNotNull($failed);
        $this->assertSame(DietPlanStatus::Failed, $failed->status);
        $this->assertNull($failed->menuJson);
        $this->assertNull($failed->pdfPath);
        $this->assertSame([], $failed->servings);
        $this->assertSame(0, $agent->composeDietPlanCalls);

        $again = $request->handle($owner, 7, ['mon'], $now);
        $this->assertTrue($again->created);
        $this->assertSame(DietPlanStatus::Pending, $again->status);
        $this->assertSame(0, $agent->composeDietPlanCalls);
    }

    public function test_it_calls_gemini_again_after_a_transient_failure(): void
    {
        $now = new DateTimeImmutable;
        $owner = new UserId(1);
        [$plans, $agent, $generate, $render, $files, $ticketId] = $this->pendingPlan($owner, $now, 'Avena');
        $agent->failComposeTimes = 1;
        $job = new GenerateDietPlanJob($ticketId);

        try {
            $job->handle($generate, $render, $plans, $files);
            $this->fail('The first Gemini failure should be retried.');
        } catch (AiStructuredOutputFailed) {
            $pending = $plans->findById(new DietPlanId($ticketId));
            $this->assertNotNull($pending);
            $this->assertSame(DietPlanStatus::Pending, $pending->status);
            $this->assertSame(1, $agent->composeDietPlanCalls);
        }

        $job->handle($generate, $render, $plans, $files);

        $ready = $plans->findById(new DietPlanId($ticketId));
        $this->assertNotNull($ready);
        $this->assertSame(DietPlanStatus::Ready, $ready->status);
        $this->assertSame(2, $agent->composeDietPlanCalls);
    }

    public function test_it_leaves_a_ready_plan_untouched_when_gemini_times_out(): void
    {
        $now = new DateTimeImmutable;
        $owner = new UserId(1);
        [$plans, $agent, $generate, $render, $files, $ticketId] = $this->pendingPlan($owner, $now, 'Avena');

        (new GenerateDietPlanJob($ticketId))->handle($generate, $render, $plans, $files);
        $this->timeOut(new GenerateDietPlanJob($ticketId), $plans);

        $ready = $plans->findById(new DietPlanId($ticketId));
        $this->assertNotNull($ready);
        $this->assertSame(DietPlanStatus::Ready, $ready->status);
        $this->assertNotNull($ready->pdfPath);
        $this->assertSame(1, $agent->composeDietPlanCalls);
    }

    public function test_it_marks_the_plan_failed_when_generation_throws(): void
    {
        $now = new DateTimeImmutable;
        $owner = new UserId(1);
        [$plans, $agent, $generate, $render, $files, $ticketId] = $this->pendingPlan($owner, $now, 'Leche desnatada', true);

        $this->expectException(AllergenInMenu::class);

        try {
            (new GenerateDietPlanJob($ticketId))->handle($generate, $render, $plans, $files);
        } finally {
            $failed = $plans->findById(new DietPlanId($ticketId));
            $this->assertNotNull($failed);
            $this->assertSame(DietPlanStatus::Failed, $failed->status);
            $this->assertSame(1, $agent->composeDietPlanCalls);
        }
    }

    private function timeOut(GenerateDietPlanJob $job, InMemoryDietPlanRepository $plans): void
    {
        $container = new Container;
        $container->instance(DietPlanRepository::class, $plans);
        $previous = Container::getInstance();
        Container::setInstance($container);

        try {
            $job->failed(new TimeoutExceededException(
                'App\Infrastructure\Queue\GenerateDietPlanJob has timed out.',
            ));
        } finally {
            Container::setInstance($previous);
        }
    }

    /**
     * @return array{InMemoryDietPlanRepository, FakeAiAgent, GenerateDietPlan, RenderDietPlanPdf, InMemoryDietPlanPdfStore, int, RequestDietPlan}
     */
    private function pendingPlan(UserId $owner, DateTimeImmutable $now, string $food, bool $allergic = false): array
    {
        $member = new UserId(2);
        $households = new InMemoryHouseholdRepository;
        $profiles = new InMemoryProfileRepository;
        $snapshots = new InMemoryBodySnapshotRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $plans = new InMemoryDietPlanRepository;
        $analyses = new InMemoryProgressAnalysisRepository;
        $household = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $owner)->addMember($member),
        );
        $this->assertNotNull($household->id);

        if ($allergic) {
            $preferences->addExclude(FoodExclude::create(
                $household->id,
                $owner,
                new FoodName('leche'),
                ExclusionReason::Allergy,
            ));
        }

        foreach ([$owner, $member] as $userId) {
            (new CreateProfile($profiles))->handle(
                $userId,
                'female',
                '1996-11-21',
                170,
                'light',
                [],
                'lose',
                14,
            );
            $weight = new Weight(70.0);
            $snapshots->save(BodySnapshot::create(
                $userId,
                $weight,
                BodyMassIndex::from(new Height(170), $weight),
                $now->modify('-2 days'),
            ));
        }

        $meal = new DietMeal(DietMeal::LUNCH, [
            new DietFood($food, [
                new MemberPortion($owner->value, 120),
                new MemberPortion($member->value, 90),
            ]),
        ]);
        $agent = new FakeAiAgent(structuredOutput: new DietMenu([
            new DietDay(0, 'Lunes', [$meal]),
        ]));
        $users = new InMemoryUserDirectory;
        $users->add(new UserRecord($owner, 'Ada', 'ada@example.com'));
        $users->add(new UserRecord($member, 'Bob', 'bob@example.com'));
        $collector = new CollectDietPlanInputs($profiles, $snapshots, $preferences, $analyses);
        $request = new RequestDietPlan($households, $collector, $plans, $analyses);
        $ticket = $request->handle($owner, 7, ['mon'], $now);

        return [
            $plans,
            $agent,
            new GenerateDietPlan($plans, $households, $collector, $agent),
            new RenderDietPlanPdf($plans, $households, $users, new FakePdfGenerator),
            new InMemoryDietPlanPdfStore,
            $ticket->id->value,
            $request,
        ];
    }
}
