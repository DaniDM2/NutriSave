<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Application\Profile\CreateProfile;
use App\Application\Profile\ScaleReading;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Shared\ValueObjects\UserId;
use App\Livewire\Profile\CaptureScaleReading;
use App\Models\BodySnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fakes\FakeAiAgent;
use Tests\TestCase;

class CaptureScaleReadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_it_prefills_from_the_scale_reading_without_persisting(): void
    {
        $user = $this->userWithProfile();
        $this->bindReading(80.5, 18.5, 42.0, 55.1);

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->assertHasNoErrors()
            ->assertSet('ready', true)
            ->assertSet('interpreting', false)
            ->assertSet('weightKg', 80.5)
            ->assertSet('bodyFat', 18.5)
            ->assertSet('muscle', 42.0)
            ->assertSet('water', 55.1)
            ->assertSee('Revisa los valores y confirma.');

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_confirms_a_scale_snapshot_with_photos(): void
    {
        $user = $this->userWithProfile();
        $this->bindReading(80.5, 18.5, 42.0, 55.1);

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('side.jpg'),
            ])
            ->call('interpret')
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSet('status', 'Peso registrado.')
            ->assertDispatched('snapshot-recorded');

        $snapshot = BodySnapshot::query()->first();
        $this->assertNotNull($snapshot);
        $this->assertSame((int) $user->id, $snapshot->user_id);
        $this->assertSame(80.5, $snapshot->weight_kg);
        $this->assertSame(24.8, $snapshot->bmi);
        $this->assertSame('scale_ai', $snapshot->origin);
        $this->assertSame(18.5, $snapshot->body_fat_percent);
        $this->assertSame(42.0, $snapshot->muscle_percent);
        $this->assertSame(55.1, $snapshot->water_percent);
        $this->assertNull($snapshot->photo_paths);
        $this->assertSame([], $this->storedScalePhotos($user));
    }

    public function test_it_confirms_unreadable_values_as_scale_ai_when_the_user_fills_weight(): void
    {
        $user = $this->userWithProfile();
        $this->bindReading(null, null, null, null);

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->assertSet('ready', true)
            ->assertSet('weightKg', null)
            ->set('weightKg', 80)
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSet('status', 'Peso registrado.');

        $this->assertDatabaseHas('body_snapshots', [
            'user_id' => $user->id,
            'weight_kg' => 80,
            'origin' => 'scale_ai',
        ]);
    }

    public function test_it_shows_an_error_when_the_provider_is_not_configured(): void
    {
        $user = $this->userWithProfile();
        $this->app->instance(AiAgent::class, new FakeAiAgent(configured: false));

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->assertSet('ready', false)
            ->assertSet('interpreting', false)
            ->assertSet('allowFallbackRetry', true)
            ->assertSet(
                'status',
                'No se pudieron leer las fotos. Puedes registrar el peso a mano o reintentar con el modelo alternativo.',
            )
            ->assertSee('Reintentar con el modelo alternativo');

        $this->assertDatabaseCount('body_snapshots', 0);
        $this->assertCount(1, $this->storedScalePhotos($user));
    }

    public function test_it_retries_with_the_fallback_model_after_a_failed_reading(): void
    {
        $user = $this->userWithProfile();
        $reading = new ScaleReading;
        $reading->weightKg = 80.8;
        $this->app->instance(AiAgent::class, new FakeAiAgent(
            structuredOutput: $reading,
            failPrimary: true,
        ));

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->assertSet('allowFallbackRetry', true)
            ->assertSet('ready', false)
            ->call('retryWithFallback')
            ->assertSet('ready', true)
            ->assertSet('weightKg', 80.8)
            ->assertSet('allowFallbackRetry', false)
            ->assertDontSee('Reintentar con el modelo alternativo');

        $this->assertDatabaseCount('body_snapshots', 0);
        $this->assertSame([], $this->storedScalePhotos($user));
    }

    public function test_it_validates_required_photos(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->call('interpret')
            ->assertHasErrors(['photos'])
            ->assertSee('Selecciona al menos una foto de la báscula.')
            ->assertDontSee('validation.required');

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_rejects_more_than_five_photos(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
                UploadedFile::fake()->image('5.jpg'),
                UploadedFile::fake()->image('6.jpg'),
            ])
            ->call('interpret')
            ->assertHasErrors(['photos'])
            ->assertSee('Puedes subir como máximo 5 fotos.');

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_validates_required_weight_on_confirm(): void
    {
        $user = $this->userWithProfile();
        $this->bindReading(null, null, null, null);

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->call('confirm')
            ->assertHasErrors(['weightKg']);

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    private function bindReading(
        ?float $weightKg,
        ?float $bodyFat,
        ?float $muscle,
        ?float $water,
    ): void {
        $reading = new ScaleReading;
        $reading->weightKg = $weightKg;
        $reading->bodyFat = $bodyFat;
        $reading->muscle = $muscle;
        $reading->water = $water;

        $this->app->instance(AiAgent::class, new FakeAiAgent(structuredOutput: $reading));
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

    /**
     * @return list<string>
     */
    private function storedScalePhotos(User $user): array
    {
        $directory = Storage::disk('local')->path('scale-readings/'.$user->id);
        $photos = glob($directory.'/*');

        return $photos === false ? [] : $photos;
    }
}
