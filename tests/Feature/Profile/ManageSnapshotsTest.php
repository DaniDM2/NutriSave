<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Application\Profile\CreateProfile;
use App\Application\Profile\RecordBodySnapshot;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\AnalyzeProgressJob;
use App\Livewire\Profile\ManageSnapshots;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\Fakes\FakeAiAgent;
use Tests\TestCase;

class ManageSnapshotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_redirects_guests_to_login(): void
    {
        $this->get(route('snapshots'))
            ->assertRedirect(route('login'));
    }

    public function test_it_prompts_to_complete_the_profile_when_missing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('snapshots'))
            ->assertRedirect(route('profile'));

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Peso')
            ->assertSee('Completa tu perfil para registrar el peso')
            ->assertDontSee('Ir al perfil')
            ->assertDontSee('Registrar peso')
            ->assertDontSee('Aún no hay registros.')
            ->assertDontSee('Tu último peso es de hace')
            ->assertDontSee('Fotos de la báscula')
            ->assertDontSee('Elegir archivos')
            ->assertDontSee('Leer báscula');
    }

    public function test_it_shows_the_form_and_empty_history_when_the_user_has_a_profile(): void
    {
        $user = $this->userWithProfile();

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Peso')
            ->assertSee('Registrar peso')
            ->assertSee('Fotos de la báscula')
            ->assertSee('Elegir archivos')
            ->assertSee('Leer báscula')
            ->assertSee('Aún no hay registros.')
            ->assertSee('scale-reading-accepted')
            ->assertDontSee('Confirmar peso')
            ->assertDontSee('Completa tu perfil para registrar el peso')
            ->assertDontSee('Tu último peso es de hace');
    }

    public function test_it_records_a_manual_snapshot(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('status', 'Peso registrado.')
            ->assertDontSee('Aún no hay registros.')
            ->assertSee('80')
            ->assertSee('24.7');

        $this->assertDatabaseHas('body_snapshots', [
            'user_id' => $user->id,
            'weight_kg' => 80,
            'bmi' => 24.7,
            'body_fat_percent' => null,
            'muscle_percent' => null,
            'water_percent' => null,
        ]);
        $this->assertDatabaseCount('body_snapshots', 1);
    }

    public function test_it_dispatches_progress_analysis_after_saving_a_snapshot(): void
    {
        Bus::fake();
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('status', 'Peso registrado.')
            ->assertSee('Analizando tu progreso…');

        Bus::assertDispatched(AnalyzeProgressJob::class);
        $this->assertDatabaseCount('progress_analyses', 0);
    }

    public function test_it_stores_a_ready_analysis_when_the_agent_answers(): void
    {
        $this->app->instance(AiAgent::class, new FakeAiAgent);
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertHasNoErrors();

        $snapshot = $this->app->make(BodySnapshotRepository::class)
            ->findLatestByUserId(new UserId((int) $user->id));
        $this->assertNotNull($snapshot?->id);
        $analysis = $this->app->make(ProgressAnalysisRepository::class)
            ->findByBodySnapshotId($snapshot->id);

        $this->assertNotNull($analysis);
        $this->assertSame(ProgressAnalysisStatus::Ready, $analysis->status);
        $this->assertSame('Peso estable.', $analysis->summary);
        $this->assertNull($analysis->previousBodySnapshotId);
    }

    public function test_it_shows_the_ready_analysis_in_a_popup_after_saving(): void
    {
        $this->app->instance(AiAgent::class, new FakeAiAgent);
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Análisis de progreso')
            ->assertSee('Peso estable.')
            ->assertSee('Mantén el plan.')
            ->assertDontSee('Analizando tu progreso…')
            ->call('dismissAnalysis')
            ->assertDontSee('Análisis de progreso')
            ->assertSee('Peso estable.')
            ->assertSee('Mantén el plan.');
    }

    public function test_it_polls_until_the_analysis_is_ready(): void
    {
        Bus::fake();
        $this->app->instance(AiAgent::class, new FakeAiAgent);
        $user = $this->userWithProfile();

        $component = Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertSee('Analizando tu progreso…')
            ->assertDontSee('Peso estable.');

        $snapshot = $this->app->make(BodySnapshotRepository::class)
            ->findLatestByUserId(new UserId((int) $user->id));
        $this->assertNotNull($snapshot?->id);

        $this->app->make(ProgressAnalysisRepository::class)->save(new ProgressAnalysis(
            new UserId((int) $user->id),
            $snapshot->id,
            null,
            'Peso estable.',
            'Mantén el plan.',
            null,
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        ));

        $component->call('pullAnalysis')
            ->assertSee('Peso estable.')
            ->assertSee('Mantén el plan.')
            ->assertDontSee('Analizando tu progreso…');
    }

    public function test_it_shows_a_failed_analysis_in_the_popup(): void
    {
        $this->app->instance(AiAgent::class, new FakeAiAgent(configured: false));
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('No se ha podido analizar el progreso.')
            ->assertDontSee('Peso estable.');
    }

    public function test_it_shows_the_analysis_under_each_history_row(): void
    {
        $this->app->instance(AiAgent::class, new FakeAiAgent);
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 82)
            ->set('bodyFat', 19.0)
            ->call('save')
            ->call('dismissAnalysis')
            ->set('weightKg', 80)
            ->set('bodyFat', 18.5)
            ->call('save')
            ->call('dismissAnalysis')
            ->assertSeeInOrder(['80', 'Peso estable.', '82', 'Peso estable.'])
            ->assertSee('-2 kg')
            ->assertSee('-0.5');

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->assertDontSee('Análisis de progreso')
            ->assertSee('Peso estable.')
            ->assertSee('Mantén el plan.');
    }

    public function test_it_records_optional_composition(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->set('bodyFat', 18.5)
            ->set('muscle', 42)
            ->set('water', 55.1)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('18.5')
            ->assertSee('42')
            ->assertSee('55.1');

        $this->assertDatabaseHas('body_snapshots', [
            'user_id' => $user->id,
            'body_fat_percent' => 18.5,
            'muscle_percent' => 42.0,
            'water_percent' => 55.1,
        ]);
    }

    public function test_it_lists_snapshots_newest_first_on_remount(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 82)
            ->call('save')
            ->set('weightKg', 80)
            ->call('save');

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->assertSeeInOrder(['80', '82']);
    }

    public function test_it_validates_required_weight(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->call('save')
            ->assertHasErrors(['weightKg']);

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_does_not_record_when_the_profile_is_missing(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->set('weightKg', 80)
            ->call('save')
            ->assertSet('status', 'Completa tu perfil para registrar el peso.')
            ->assertSet('hasProfile', false);

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_shows_the_weight_form_as_soon_as_the_profile_is_saved(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->assertSet('hasProfile', false)
            ->assertDontSee('Registrar peso');

        $this->app->make(CreateProfile::class)->handle(
            new UserId((int) $user->id),
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            7,
        );

        $component->dispatch('profile-saved')
            ->assertSet('hasProfile', true)
            ->assertSee('Registrar peso')
            ->assertDontSee('Completa tu perfil para registrar el peso');
    }

    public function test_it_shows_a_stale_notice_until_a_new_snapshot_is_recorded(): void
    {
        $user = $this->userWithProfile();
        $this->seedSnapshot(new UserId((int) $user->id), new DateTimeImmutable('-10 days'));

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->assertSee('Tu último peso es de hace')
            ->assertSee('(cadencia cada 7)')
            ->set('weightKg', 79)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDontSee('Tu último peso es de hace');
    }

    public function test_it_fills_the_form_from_a_scale_reading_without_persisting(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->dispatch(
                'scale-reading-accepted',
                weightKg: 80.5,
                bodyFat: 18.5,
                muscle: 42.0,
                water: 55.1,
            )
            ->assertSet('weightKg', 80.5)
            ->assertSet('bodyFat', 18.5)
            ->assertSet('muscle', 42.0)
            ->assertSet('water', 55.1)
            ->assertSee('Aún no hay registros.');

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_saves_a_prefilled_scale_reading(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->dispatch(
                'scale-reading-accepted',
                weightKg: 80.5,
                bodyFat: 18.5,
                muscle: 42.0,
                water: 55.1,
            )
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('status', 'Peso registrado.')
            ->assertSet('weightKg', null);

        $this->assertDatabaseHas('body_snapshots', [
            'user_id' => $user->id,
            'weight_kg' => 80.5,
            'bmi' => 24.8,
            'body_fat_percent' => 18.5,
            'muscle_percent' => 42.0,
            'water_percent' => 55.1,
        ]);
        $this->assertDatabaseCount('body_snapshots', 1);
    }

    public function test_it_refreshes_history_when_a_scale_snapshot_is_recorded(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(ManageSnapshots::class)
            ->assertSee('Aún no hay registros.')
            ->tap(function () use ($user): void {
                $this->app->make(RecordBodySnapshot::class)->handle(
                    new UserId((int) $user->id),
                    80.0,
                );
            })
            ->dispatch('snapshot-recorded')
            ->assertDontSee('Aún no hay registros.')
            ->assertSee('80')
            ->assertSee('24.7');
    }

    private function userWithProfile(): User
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->app->make(CreateProfile::class)->handle(
            new UserId((int) $user->id),
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            7,
        );

        return $user;
    }

    private function seedSnapshot(UserId $userId, DateTimeImmutable $recordedAt): void
    {
        $weight = new Weight(80.0);

        $this->app->make(BodySnapshotRepository::class)->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            $recordedAt,
        ));
    }
}
