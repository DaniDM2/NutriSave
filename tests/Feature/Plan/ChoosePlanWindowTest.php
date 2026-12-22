<?php

declare(strict_types=1);

namespace Tests\Feature\Plan;

use App\Application\Household\CreateHousehold;
use App\Application\Profile\CreateProfile;
use App\Application\Profile\RecordBodySnapshot;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use App\Livewire\Plan\ChoosePlanWindow;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ChoosePlanWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_redirects_guests_to_login(): void
    {
        $this->get(route('plan-window'))
            ->assertRedirect(route('login'));
    }

    public function test_it_shows_a_message_and_no_form_without_a_household(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('plan-window'))
            ->assertOk()
            ->assertSee('Ventana del plan')
            ->assertSee('Crea un hogar para elegir la ventana del plan.')
            ->assertDontSee('Duración')
            ->assertDontSee('Comprobar')
            ->assertDontSee('Generar dieta')
            ->assertDontSee('Hay un plan vigente');
    }

    public function test_it_shows_a_notice_with_the_generation_date_when_a_ready_plan_is_still_active(): void
    {
        $user = $this->userInHousehold();
        $userId = new UserId((int) $user->id);
        $this->createProfile($user, 14);
        $this->app->make(RecordBodySnapshot::class)->handle($userId, 80.0);
        $plan = $this->savePlan($user, DietPlanStatus::Ready, 'aa');
        $this->assertNotNull($plan->generatedAt);

        $this->actingAs($user)
            ->get(route('plan-window'))
            ->assertOk()
            ->assertSee('Hay un plan vigente. Generada el '.$plan->generatedAt->format('d/m/Y').'.')
            ->assertSee('data-status="ok"', false)
            ->assertSee('Duración')
            ->assertSee('Comprobar');

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->assertSee('Hay un plan vigente. Generada el '.$plan->generatedAt->format('d/m/Y').'.')
            ->set('duration', 'weekly')
            ->set('days', ['mon'])
            ->call('review')
            ->assertSee('Vigente')
            ->assertSee('Generar dieta')
            ->assertDontSee('Falta un perfil o un peso vigente.');
    }

    public function test_it_hides_the_notice_when_the_latest_ready_plan_has_passed_its_duration(): void
    {
        $this->travelTo(new DateTimeImmutable('-8 days'));
        $user = $this->userInHousehold();
        $this->savePlan($user, DietPlanStatus::Ready, 'bb');
        $this->travelBack();

        $this->actingAs($user)
            ->get(route('plan-window'))
            ->assertOk()
            ->assertSee('Duración')
            ->assertSee('Comprobar')
            ->assertDontSee('Hay un plan vigente')
            ->assertDontSee('data-status="ok"', false);
    }

    public function test_it_hides_the_notice_when_there_is_no_ready_plan(): void
    {
        $user = $this->userInHousehold();
        $this->savePlan($user, DietPlanStatus::Pending, 'cc');

        $this->actingAs($user)
            ->get(route('plan-window'))
            ->assertOk()
            ->assertSee('Duración')
            ->assertSee('Comprobar')
            ->assertDontSee('Hay un plan vigente')
            ->assertDontSee('data-status="ok"', false);
    }

    public function test_it_rejects_a_custom_length_below_one(): void
    {
        $user = $this->userInHousehold();
        $before = $this->rowCounts();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'custom')
            ->set('customDays', 0)
            ->set('days', ['mon'])
            ->call('review')
            ->assertHasErrors(['customDays'])
            ->assertHasNoErrors(['duration', 'days'])
            ->assertSet('reviewed', false)
            ->assertSet('members', [])
            ->assertDontSee('Estado de cada miembro');

        $this->assertSame($before, $this->rowCounts());
        $this->assertSame(0, DB::table('food_preferences')->count());
    }

    public function test_it_rejects_a_custom_length_above_twenty_eight(): void
    {
        $user = $this->userInHousehold();
        $before = $this->rowCounts();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'custom')
            ->set('customDays', 29)
            ->set('days', ['mon'])
            ->call('review')
            ->assertHasErrors(['customDays'])
            ->assertSet('reviewed', false)
            ->assertSet('members', []);

        $this->assertSame($before, $this->rowCounts());
    }

    public function test_it_accepts_custom_lengths_from_one_to_twenty_eight_without_writing(): void
    {
        $user = $this->userInHousehold();

        foreach ([1, 28] as $days) {
            $before = $this->rowCounts();

            Livewire::actingAs($user)
                ->test(ChoosePlanWindow::class)
                ->set('duration', 'custom')
                ->set('customDays', $days)
                ->set('days', ['fri'])
                ->call('review')
                ->assertHasNoErrors()
                ->assertSet('reviewed', true);

            $this->assertSame($before, $this->rowCounts());
        }

        $this->assertSame(0, DB::table('food_preferences')->count());
    }

    public function test_it_rejects_zero_days(): void
    {
        $user = $this->userInHousehold();
        $before = $this->rowCounts();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', [])
            ->call('review')
            ->assertHasErrors(['days'])
            ->assertHasNoErrors(['duration'])
            ->assertSee('El campo días es obligatorio.')
            ->assertDontSee('validation.required')
            ->assertSet('reviewed', false)
            ->assertSet('members', [])
            ->assertDontSee('Estado de cada miembro');

        $this->assertSame($before, $this->rowCounts());
        $this->assertSame(0, DB::table('food_preferences')->count());
    }

    public function test_it_selects_all_weekdays(): void
    {
        $user = $this->userInHousehold();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->assertSee('Seleccionar todos')
            ->set('days', ['mon'])
            ->call('selectAllDays')
            ->assertSet('days', ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']);
    }

    public function test_it_rejects_a_day_outside_the_week(): void
    {
        $user = $this->userInHousehold();
        $before = $this->rowCounts();

        Livewire::actingAs($user)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'biweekly')
            ->set('days', ['holiday'])
            ->call('review')
            ->assertHasErrors(['days.0'])
            ->assertSet('reviewed', false)
            ->assertSet('members', []);

        $this->assertSame($before, $this->rowCounts());
    }

    public function test_it_shows_each_member_readiness_without_writing_rows(): void
    {
        $owner = User::factory()->create(['name' => 'Ada']);
        $missingProfile = User::factory()->create(['name' => 'Bob']);
        $missingSnapshot = User::factory()->create(['name' => 'Cal']);
        $stale = User::factory()->create(['name' => 'Dee']);

        $this->app->make(CreateHousehold::class)->handle(new UserId((int) $owner->id), 'Casa Ada');
        $households = $this->app->make(HouseholdRepository::class);
        $household = $households->findByUserId(new UserId((int) $owner->id));
        $this->assertNotNull($household);

        foreach ([$missingProfile, $missingSnapshot, $stale] as $member) {
            $household = $household->addMember(new UserId((int) $member->id));
        }

        $households->save($household);

        $this->createProfile($owner, 7);
        $this->app->make(RecordBodySnapshot::class)->handle(new UserId((int) $owner->id), 80.0);
        $this->createProfile($missingSnapshot, 7);
        $this->createProfile($stale, 7);
        $this->seedSnapshot(new UserId((int) $stale->id), new DateTimeImmutable('-10 days'));

        $before = $this->rowCounts();

        $component = Livewire::actingAs($owner)
            ->test(ChoosePlanWindow::class)
            ->set('duration', 'weekly')
            ->set('days', ['mon', 'tue', 'wed', 'thu', 'fri'])
            ->call('review')
            ->assertHasNoErrors()
            ->assertSet('reviewed', true)
            ->assertSee('Estado de cada miembro')
            ->assertSee('Ada')
            ->assertSee('Vigente')
            ->assertSee('Bob')
            ->assertSee('Sin perfil')
            ->assertSee('Cal')
            ->assertSee('Sin peso')
            ->assertSee('Dee')
            ->assertSee('Caducado')
            ->assertSee('Falta un perfil o un peso vigente.')
            ->assertDontSee('Generar dieta');

        $members = $component->get('members');
        $this->assertSame(
            [
                ['Ada', 'current', 'Vigente'],
                ['Bob', 'missing_profile', 'Sin perfil'],
                ['Cal', 'missing_snapshot', 'Sin peso'],
                ['Dee', 'stale', 'Caducado'],
            ],
            array_map(
                fn (array $member): array => [$member['name'], $member['readiness'], $member['label']],
                $members,
            ),
        );

        $this->assertSame($before, $this->rowCounts());
        $this->assertSame(0, DB::table('food_preferences')->count());
    }

    private function userInHousehold(): User
    {
        $user = User::factory()->create();
        $this->app->make(CreateHousehold::class)->handle(new UserId((int) $user->id), 'Casa Ada');

        return $user;
    }

    private function savePlan(User $user, DietPlanStatus $status, string $hashByte): DietPlan
    {
        $household = $this->app->make(HouseholdRepository::class)
            ->findByUserId(new UserId((int) $user->id));
        $this->assertNotNull($household);
        $this->assertNotNull($household->id);

        return $this->app->make(DietPlanRepository::class)->save(new DietPlan(
            $household->id,
            new InputHash(str_repeat($hashByte, 32)),
            7,
            [Weekday::Monday],
            $status,
            $status === DietPlanStatus::Pending ? null : '{}',
            null,
            [],
        ));
    }

    private function createProfile(User $user, int $cadence): void
    {
        $this->app->make(CreateProfile::class)->handle(
            new UserId((int) $user->id),
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            $cadence,
        );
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

    /**
     * @return array<string, int>
     */
    private function rowCounts(): array
    {
        $counts = [];

        foreach (Schema::getTableListing() as $table) {
            $name = str_contains($table, '.') ? substr($table, (int) strrpos($table, '.') + 1) : $table;

            if ($name === 'sqlite_sequence') {
                continue;
            }

            $counts[$name] = DB::table($name)->count();
        }

        ksort($counts);

        return $counts;
    }
}
