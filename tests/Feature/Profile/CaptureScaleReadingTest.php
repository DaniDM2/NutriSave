<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Application\Profile\CreateProfile;
use App\Application\Profile\ScaleReading;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Shared\ValueObjects\UserId;
use App\Livewire\Profile\CaptureScaleReading;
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
            ->assertSee('Aceptar lectura')
            ->assertSee('Rechazar lectura')
            ->assertDontSee('Confirmar peso');

        $this->assertDatabaseCount('body_snapshots', 0);
    }

    public function test_it_rejects_the_reading_and_resets_the_upload_form(): void
    {
        $user = $this->userWithProfile();
        $this->bindReading(80.5, 18.5, 42.0, 55.1);

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->assertSet('ready', true)
            ->tap(function () use ($user): void {
                Storage::disk('local')->put('scale-readings/'.$user->id.'/leftover.jpg', 'x');
            })
            ->call('reject')
            ->assertHasNoErrors()
            ->assertNotDispatched('scale-reading-accepted')
            ->assertSet('ready', false)
            ->assertSet('interpreting', false)
            ->assertSet('photos', [])
            ->assertSet('weightKg', null)
            ->assertSet('bodyFat', null)
            ->assertSet('muscle', null)
            ->assertSet('water', null)
            ->assertSet('status', '')
            ->assertSee('Leer báscula')
            ->assertSee('Máximo 5 fotos')
            ->assertDontSee('Aceptar lectura')
            ->assertDontSee('Rechazar lectura');

        $this->assertDatabaseCount('body_snapshots', 0);
        $this->assertSame([], $this->storedScalePhotos($user));
    }

    public function test_it_shows_a_max_five_photos_hint_on_the_upload_form(): void
    {
        $user = $this->userWithProfile();

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->assertSee('Máximo 5 fotos')
            ->assertSee('Leer báscula');
    }

    public function test_it_accepts_the_reading_into_the_form_without_persisting(): void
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
            ->call('accept')
            ->assertHasNoErrors()
            ->assertDispatched('scale-reading-accepted', function (string $event, array $params): bool {
                return $event === 'scale-reading-accepted'
                    && $params['weightKg'] == 80.5
                    && $params['bodyFat'] == 18.5
                    && $params['muscle'] == 42.0
                    && $params['water'] == 55.1;
            })
            ->assertNotDispatched('snapshot-recorded')
            ->assertSet('status', 'Valores copiados. Revisa el formulario y registra el peso.')
            ->assertSet('ready', false)
            ->assertSet('interpreting', false)
            ->assertSet('weightKg', null)
            ->assertSet('bodyFat', null)
            ->assertSet('muscle', null)
            ->assertSet('water', null)
            ->assertSee('Leer báscula')
            ->assertDontSee('Aceptar lectura');

        $this->assertDatabaseCount('body_snapshots', 0);
        $this->assertSame([], $this->storedScalePhotos($user));
    }

    public function test_it_accepts_an_unreadable_reading_without_persisting(): void
    {
        $user = $this->userWithProfile();
        $this->bindReading(null, null, null, null);

        Livewire::actingAs($user)
            ->test(CaptureScaleReading::class)
            ->set('photos', [UploadedFile::fake()->image('scale.jpg')])
            ->call('interpret')
            ->assertSet('ready', true)
            ->assertSet('weightKg', null)
            ->assertSee('No leído')
            ->call('accept')
            ->assertHasNoErrors()
            ->assertDispatched(
                'scale-reading-accepted',
                weightKg: null,
                bodyFat: null,
                muscle: null,
                water: null,
            );

        $this->assertDatabaseCount('body_snapshots', 0);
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
            ->assertSet('status', 'No se pudieron leer las fotos. Puedes registrar el peso a mano.')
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
