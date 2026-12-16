<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Household\CreateHousehold;
use App\Application\Profile\CreateProfile;
use App\Application\Profile\RecordBodySnapshot;
use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\SnapshotOrigin;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_redirects_guests_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_it_prompts_to_complete_the_profile_when_missing(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Inicio')
            ->assertSee('Hogar')
            ->assertSee('Perfil')
            ->assertSee('Plan')
            ->assertDontSee('Ir al hogar')
            ->assertDontSee('Ir al perfil')
            ->assertDontSee('Ir al plan')
            ->assertSee('Completa tu perfil para generar una dieta')
            ->assertSee('Generar dieta')
            ->assertSee('disabled', false)
            ->assertDontSee('inline-block rounded-lg bg-emerald-700', false)
            ->assertDontSee('Elige la duración y los días para generar la dieta del hogar.')
            ->assertSee('Ada Lovelace')
            ->assertSee('Cerrar sesión')
            ->assertDontSee('La generación de dieta llegará más adelante')
            ->assertDontSee('Tu último peso es de hace')
            ->assertDontSee('Neuron AI')
            ->assertDontSee('Preguntar')
            ->assertDontSee('Descargar PDF')
            ->assertDontSee('Generada el')
            ->assertDontSee('Desayuno')
            ->assertDontSee('Livewire 4');
    }

    public function test_it_does_not_prompt_for_profile_when_one_exists(): void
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

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Generar dieta')
            ->assertSee('disabled', false)
            ->assertDontSee('inline-block rounded-lg bg-emerald-700', false)
            ->assertSee('Registra tu peso para generar una dieta')
            ->assertDontSee('Completa tu perfil para generar una dieta')
            ->assertDontSee('Elige la duración y los días para generar la dieta del hogar.')
            ->assertDontSee('Tu último peso es de hace');
    }

    public function test_it_does_not_prompt_for_a_snapshot_when_one_exists(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $userId = new UserId((int) $user->id);
        $this->app->make(CreateProfile::class)->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            7,
        );
        $this->app->make(RecordBodySnapshot::class)->handle($userId, 80.0);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Generar dieta')
            ->assertSee('Elige la duración y los días para generar la dieta del hogar.')
            ->assertSee('inline-block rounded-lg bg-emerald-700', false)
            ->assertDontSee('disabled', false)
            ->assertDontSee('Completa tu perfil para generar una dieta')
            ->assertDontSee('Registra tu peso para generar una dieta')
            ->assertDontSee('Tu último peso es de hace')
            ->assertDontSee('Descargar PDF')
            ->assertDontSee('Generada el')
            ->assertDontSee('Desayuno');
    }

    public function test_it_prompts_when_the_snapshot_is_stale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $userId = new UserId((int) $user->id);
        $this->app->make(CreateProfile::class)->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            7,
        );
        $this->seedSnapshot($userId, new DateTimeImmutable('-10 days'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tu último peso es de hace')
            ->assertSee('(cadencia cada 7)')
            ->assertSee('disabled', false)
            ->assertDontSee('inline-block rounded-lg bg-emerald-700', false)
            ->assertDontSee('Registra tu peso para generar una dieta')
            ->assertDontSee('Elige la duración y los días para generar la dieta del hogar.');
    }

    public function test_it_shows_the_latest_ready_plan_with_date_food_and_download(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);
        $userId = new UserId((int) $user->id);
        $this->actingAs($user);
        $household = $this->app->make(CreateHousehold::class)->handle($userId, 'Casa Ada');
        $this->assertNotNull($household->id);
        $this->prepareProfile($userId);
        $this->app->make(RecordBodySnapshot::class)->handle($userId, 80.0);

        $this->travelTo(new DateTimeImmutable('2026-12-16 10:00:00'));
        $plan = $this->savePlan($household->id, $userId, DietPlanStatus::Ready, 'aa', 'Avena', 60, 'diet-plans/home/ready.pdf');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Avena')
            ->assertSee('Ada Lovelace · 60 g')
            ->assertSee('Lunes')
            ->assertSee('Desayuno')
            ->assertSee('Generada el 16/12/2026')
            ->assertSee('Descargar PDF')
            ->assertSee(route('diet-plan.download', $plan->id?->value), false)
            ->assertDontSee('Semana 1')
            ->assertDontSee('Ir al hogar')
            ->assertDontSee('Ir al perfil')
            ->assertDontSee('Ir al plan');
    }

    public function test_it_hides_the_plan_when_none_is_ready(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);
        $userId = new UserId((int) $user->id);
        $this->actingAs($user);
        $household = $this->app->make(CreateHousehold::class)->handle($userId, 'Casa Ada');
        $this->assertNotNull($household->id);
        $this->prepareProfile($userId);
        $this->app->make(RecordBodySnapshot::class)->handle($userId, 80.0);
        $this->savePlan($household->id, $userId, DietPlanStatus::Pending, 'bb', 'Pollo', 150, null);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Generar dieta')
            ->assertSee('Elige la duración y los días para generar la dieta del hogar.')
            ->assertDontSee('Descargar PDF')
            ->assertDontSee('Generada el')
            ->assertDontSee('Pollo')
            ->assertDontSee('Desayuno')
            ->assertDontSee('Ada Lovelace · 150 g');
    }

    private function prepareProfile(UserId $userId): void
    {
        $this->app->make(CreateProfile::class)->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            7,
        );
    }

    private function savePlan(
        HouseholdId $householdId,
        UserId $memberId,
        DietPlanStatus $status,
        string $hashByte,
        string $food,
        int $grams,
        ?string $pdfPath,
    ): DietPlan {
        if ($pdfPath !== null) {
            $this->app->make(DietPlanPdfStore::class)->put($pdfPath, '%PDF-stored');
        }

        return $this->app->make(DietPlanRepository::class)->save(new DietPlan(
            $householdId,
            new InputHash(str_repeat($hashByte, 32)),
            7,
            [Weekday::Monday],
            $status,
            $status === DietPlanStatus::Pending ? null : '{}',
            $pdfPath,
            [
                new DietPlanServing(0, 'Lunes', MealSlot::Breakfast, new FoodName($food), $memberId, new Grams($grams)),
            ],
        ));
    }

    private function seedSnapshot(UserId $userId, DateTimeImmutable $recordedAt): void
    {
        $weight = new Weight(80.0);

        $this->app->make(BodySnapshotRepository::class)->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            SnapshotOrigin::Manual,
            $recordedAt,
        ));
    }
}
