<?php

declare(strict_types=1);

namespace Tests\Feature\Plan;

use App\Application\Household\CreateHousehold;
use App\Application\Preference\AddFoodExclude;
use App\Application\Profile\CreateProfile;
use App\Application\Profile\RecordBodySnapshot;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\MemberPortion;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\GenerateDietPlanJob;
use App\Livewire\Plan\ChoosePlanWindow;
use App\Livewire\Profile\ManageSnapshots;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\Fakes\FakeAiAgent;
use Tests\TestCase;

class GenerateDietPlanUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_generate_only_when_every_member_is_current(): void
    {
        $user = $this->readyUser();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->assertSee('Vigente')
            ->assertSee('Generar dieta')
            ->assertDontSee('Falta un perfil o un peso vigente.');
    }

    public function test_it_downloads_the_stored_pdf_and_skips_gemini_on_a_second_request(): void
    {
        $user = $this->readyUser();
        $agent = $this->bindMenu((int) $user->id);

        $component = Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Descargar PDF')
            ->assertDontSee('Generando la dieta')
            ->assertDontSee('Generar dieta');

        $planId = $component->get('planId');
        $this->assertIsInt($planId);

        $this->actingAs($user)
            ->get(route('diet-plan.download', $planId))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="nutrisave-dieta-'.$planId.'.pdf"');

        $this->actingAs($user)
            ->get(route('diet-plan.download', $planId))
            ->assertOk();

        $component->call('review')->call('generate');

        $this->assertSame(1, $agent->composeDietPlanCalls);
    }

    public function test_it_restores_the_pdf_without_gemini_when_the_cached_file_is_missing(): void
    {
        $user = $this->readyUser();
        $agent = $this->bindMenu((int) $user->id);

        $component = Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Descargar PDF');

        $planId = $component->get('planId');
        $this->assertIsInt($planId);
        $plan = $this->app->make(DietPlanRepository::class)->findById(new DietPlanId($planId));
        $this->assertNotNull($plan?->pdfPath);
        $this->app->make(DietPlanPdfStore::class)->delete($plan->pdfPath);

        $component->call('review')
            ->call('generate')
            ->assertSee('Descargar PDF')
            ->assertDontSee('Generando la dieta');

        $this->assertSame(1, $agent->composeDietPlanCalls);
        $this->actingAs($user)
            ->get(route('diet-plan.download', $planId))
            ->assertOk();
    }

    public function test_it_polls_until_the_file_exists_and_does_not_enqueue_a_pending_plan_again(): void
    {
        Bus::fake();
        $user = $this->readyUser();
        $agent = $this->bindMenu((int) $user->id);

        $component = Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Generando la dieta…')
            ->assertDontSee('Descargar PDF');

        Bus::assertDispatchedTimes(GenerateDietPlanJob::class, 1);

        $planId = $component->get('planId');
        $this->assertIsInt($planId);

        $this->actingAs($user)
            ->get(route('diet-plan.download', $planId))
            ->assertNotFound();

        $component->call('generate');
        Bus::assertDispatchedTimes(GenerateDietPlanJob::class, 1);
        $this->assertSame(0, $agent->composeDietPlanCalls);

        $plans = $this->app->make(DietPlanRepository::class);
        $plan = $plans->findById(new DietPlanId($planId));
        $this->assertNotNull($plan);
        $path = 'diet-plans/'.$plan->householdId->value.'/'.$planId.'.pdf';
        $plans->save(new DietPlan(
            $plan->householdId,
            $plan->inputHash,
            $plan->durationDays,
            $plan->weekdays,
            DietPlanStatus::Ready,
            '{}',
            $path,
            [],
            $plan->id,
        ));
        $this->app->make(DietPlanPdfStore::class)->put($path, '%PDF-stored');

        $component->call('refreshPlan')
            ->assertSee('Descargar PDF')
            ->assertDontSee('Generando la dieta');

        $this->actingAs($user)
            ->get(route('diet-plan.download', $planId))
            ->assertOk()
            ->assertContent('%PDF-stored');
    }

    public function test_it_restores_the_generating_state_after_a_reload(): void
    {
        Bus::fake();
        $user = $this->readyUser();
        $this->bindMenu((int) $user->id);

        $planId = Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Generando la dieta…')
            ->get('planId');

        $this->assertIsInt($planId);

        $reloaded = Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->assertSee('Generando la dieta…')
            ->assertDontSee('Descargar PDF');

        $this->assertSame($planId, $reloaded->get('planId'));

        $plans = $this->app->make(DietPlanRepository::class);
        $plan = $plans->findById(new DietPlanId($planId));
        $this->assertNotNull($plan);
        $path = 'diet-plans/'.$plan->householdId->value.'/'.$planId.'.pdf';
        $plans->save(new DietPlan(
            $plan->householdId,
            $plan->inputHash,
            $plan->durationDays,
            $plan->weekdays,
            DietPlanStatus::Ready,
            '{}',
            $path,
            [],
            $plan->id,
        ));
        $this->app->make(DietPlanPdfStore::class)->put($path, '%PDF-stored');

        $reloaded->call('refreshPlan')
            ->assertDontSee('Generando la dieta');
    }

    public function test_it_lets_the_household_retry_when_gemini_does_not_answer_in_time(): void
    {
        Bus::fake();
        $user = $this->readyUser();
        $agent = $this->bindMenu((int) $user->id);

        $component = Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Generando la dieta…')
            ->assertDontSee('Descargar PDF');

        $planId = $component->get('planId');
        $this->assertIsInt($planId);

        (new GenerateDietPlanJob($planId))->failed(new TimeoutExceededException(
            'App\Infrastructure\Queue\GenerateDietPlanJob has timed out.',
        ));

        $component->call('refreshPlan')
            ->assertSee('No se ha podido generar la dieta.')
            ->assertSee('Generar dieta')
            ->assertDontSee('Descargar PDF')
            ->call('generate');

        Bus::assertDispatchedTimes(GenerateDietPlanJob::class, 2);
        $this->assertSame(0, $agent->composeDietPlanCalls);
        $this->assertSame(
            'pending',
            $this->app->make(DietPlanRepository::class)->findById(new DietPlanId($planId))?->status->value,
        );
    }

    public function test_it_shows_a_failure_when_the_menu_includes_an_allergy(): void
    {
        $user = $this->readyUser();
        $userId = new UserId((int) $user->id);
        $this->app->make(AddFoodExclude::class)->handle($userId, 'avena', ExclusionReason::Allergy);
        $agent = $this->bindMenu((int) $user->id);

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('No se ha podido generar la dieta.')
            ->assertDontSee('Descargar PDF')
            ->assertSee('Generar dieta');

        $this->assertSame(1, $agent->composeDietPlanCalls);
    }

    public function test_it_waits_for_the_latest_analysis_after_the_first_ready_plan(): void
    {
        $user = $this->readyUser();
        $this->bindMenu((int) $user->id);

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Descargar PDF');

        Bus::fake();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 79)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->assertSee('Espera al análisis del último peso.')
            ->assertDontSee('Descargar PDF');
    }

    public function test_it_hides_the_pdf_from_guests_and_from_other_households(): void
    {
        $this->get(route('diet-plan.download', 1))
            ->assertRedirect(route('login'));

        $owner = $this->readyUser();
        $this->bindMenu((int) $owner->id);

        $planId = Livewire::actingAs($owner)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->call('generate')
            ->get('planId');

        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('diet-plan.download', $planId))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('diet-plan.download', 0))
            ->assertNotFound();
    }

    private function readyUser(): User
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $this->app->make(CreateHousehold::class)->handle($userId, 'Casa Ada');
        $this->app->make(CreateProfile::class)->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            14,
        );
        $this->app->make(RecordBodySnapshot::class)->handle($userId, 80.0);

        return $user;
    }

    private function bindMenu(int $userId): FakeAiAgent
    {
        $agent = new FakeAiAgent(structuredOutput: new DietMenu([
            new DietDay(0, 'Lunes', [
                new DietMeal(DietMeal::BREAKFAST, [
                    new DietFood('Avena', [
                        new MemberPortion($userId, 60),
                    ]),
                ]),
            ]),
        ]));
        $this->app->instance(AiAgent::class, $agent);

        return $agent;
    }
}
