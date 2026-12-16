<?php

declare(strict_types=1);

namespace Tests\Feature\Preference;

use App\Application\Household\CreateHousehold;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Shared\ValueObjects\UserId;
use App\Livewire\Preferences\ManageFoodPreferences;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageFoodPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_redirects_guests_to_login(): void
    {
        $this->get(route('preferences'))
            ->assertRedirect(route('login'));
    }

    public function test_it_shows_preferences_on_the_household_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('preferences'))
            ->assertRedirect(route('household'));

        $this->get(route('household'))
            ->assertOk()
            ->assertDontSee('Alimentos del hogar')
            ->assertDontSee('Exclusiones');

        $member = $this->userInHousehold();

        $this->actingAs($member)
            ->get(route('household'))
            ->assertOk()
            ->assertSee('Preferencias')
            ->assertSee('Alimentos del hogar')
            ->assertSee('Exclusiones');
    }

    public function test_it_adds_and_removes_an_include(): void
    {
        $user = $this->userInHousehold();

        $component = Livewire::actingAs($user)
            ->test(ManageFoodPreferences::class)
            ->set('includeName', 'Tomate')
            ->call('addInclude')
            ->assertHasNoErrors()
            ->assertSet('includeName', '')
            ->assertSet('status', 'Alimento añadido.')
            ->assertSee('Tomate');

        $includes = $component->get('includes');
        $this->assertCount(1, $includes);
        $this->assertSame('Tomate', $includes[0]['name']);

        $component->call('removeInclude', $includes[0]['id'])
            ->assertHasNoErrors()
            ->assertSet('status', 'Alimento quitado.')
            ->assertSet('includes', [])
            ->assertDontSee('Tomate');
    }

    public function test_it_adds_and_removes_the_actor_exclude(): void
    {
        $user = $this->userInHousehold();

        $component = Livewire::actingAs($user)
            ->test(ManageFoodPreferences::class)
            ->set('excludeName', 'Leche')
            ->set('excludeReason', 'allergy')
            ->call('addExclude')
            ->assertHasNoErrors()
            ->assertSet('excludeName', '')
            ->assertSet('excludeReason', '')
            ->assertSet('status', 'Exclusión añadida.')
            ->assertSee('Leche')
            ->assertSee('Alergia');

        $excludes = $component->get('excludes');
        $this->assertCount(1, $excludes);
        $this->assertSame('Leche', $excludes[0]['name']);
        $this->assertSame('allergy', $excludes[0]['reason']);
        $this->assertSame('Alergia', $excludes[0]['reasonLabel']);

        $component->call('removeExclude', $excludes[0]['id'])
            ->assertHasNoErrors()
            ->assertSet('status', 'Exclusión quitada.')
            ->assertSet('excludes', [])
            ->assertDontSee('Leche');
    }

    public function test_it_shows_another_member_exclude_and_does_not_let_the_actor_remove_it(): void
    {
        $owner = User::factory()->create(['name' => 'Ada']);
        $member = User::factory()->create(['name' => 'Bob']);
        $this->app->make(CreateHousehold::class)->handle(new UserId((int) $owner->id), 'Casa Ada');
        $households = $this->app->make(HouseholdRepository::class);
        $household = $households->findByUserId(new UserId((int) $owner->id));
        $this->assertNotNull($household);
        $households->save($household->addMember(new UserId((int) $member->id)));

        Livewire::actingAs($owner)
            ->test(ManageFoodPreferences::class)
            ->set('excludeName', 'Leche')
            ->set('excludeReason', 'allergy')
            ->call('addExclude');

        $component = Livewire::actingAs($member)
            ->test(ManageFoodPreferences::class)
            ->assertSee('Leche')
            ->assertSee('Ada');

        $excludes = $component->get('excludes');
        $this->assertCount(1, $excludes);
        $this->assertFalse($excludes[0]['owned']);
        $this->assertSame('Ada', $excludes[0]['memberName']);

        $component->call('removeExclude', $excludes[0]['id'])
            ->assertSet('status', 'No encontramos esa preferencia.');

        $this->assertCount(1, $component->get('excludes'));
        $this->assertSame('Leche', $component->get('excludes')[0]['name']);
    }

    public function test_it_rejects_an_empty_include_name(): void
    {
        $user = $this->userInHousehold();

        Livewire::actingAs($user)
            ->test(ManageFoodPreferences::class)
            ->set('includeName', '   ')
            ->call('addInclude')
            ->assertHasErrors(['includeName'])
            ->assertSet('includes', []);
    }

    public function test_it_rejects_an_empty_exclude_name(): void
    {
        $user = $this->userInHousehold();

        Livewire::actingAs($user)
            ->test(ManageFoodPreferences::class)
            ->set('excludeName', '   ')
            ->set('excludeReason', 'allergy')
            ->call('addExclude')
            ->assertHasErrors(['excludeName'])
            ->assertHasNoErrors(['excludeReason'])
            ->assertSet('excludes', []);
    }

    public function test_it_rejects_a_missing_exclude_reason(): void
    {
        $user = $this->userInHousehold();

        Livewire::actingAs($user)
            ->test(ManageFoodPreferences::class)
            ->set('excludeName', 'Leche')
            ->set('excludeReason', '')
            ->call('addExclude')
            ->assertHasErrors(['excludeReason'])
            ->assertHasNoErrors(['excludeName'])
            ->assertSet('excludes', []);
    }

    private function userInHousehold(): User
    {
        $user = User::factory()->create();
        $this->app->make(CreateHousehold::class)->handle(new UserId((int) $user->id), 'Casa Ada');

        return $user;
    }
}
