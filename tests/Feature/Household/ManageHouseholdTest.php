<?php

declare(strict_types=1);

namespace Tests\Feature\Household;

use App\Infrastructure\Mail\HouseholdInvitationNotification;
use App\Livewire\Household\AcceptInvitation;
use App\Livewire\Household\ManageHousehold;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ManageHouseholdTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_redirects_guests_to_login(): void
    {
        $this->get(route('household'))
            ->assertRedirect(route('login'));
    }

    public function test_it_shows_the_create_form_when_the_user_has_no_household(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('household'))
            ->assertOk()
            ->assertSee('Crear hogar')
            ->assertDontSee('Invitar');
    }

    public function test_it_creates_a_household(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        Livewire::actingAs($user)
            ->test(ManageHousehold::class)
            ->set('name', 'Casa Ada')
            ->call('create')
            ->assertHasNoErrors()
            ->assertSet('status', 'Hogar creado.')
            ->assertSet('hasHousehold', true)
            ->assertSee('Casa Ada')
            ->assertSee('Ada Lovelace')
            ->assertSee('Titular');

        $this->assertDatabaseHas('households', ['name' => 'Casa Ada']);
        $this->assertDatabaseHas('household_members', [
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
    }

    public function test_it_invites_by_email_and_lists_the_pending_invitation(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'ada@example.com']);

        Livewire::actingAs($owner)
            ->test(ManageHousehold::class)
            ->set('name', 'Casa Ada')
            ->call('create')
            ->set('inviteEmail', 'Carol@Example.com')
            ->call('invite')
            ->assertHasNoErrors()
            ->assertSet('status', 'Invitación enviada.')
            ->assertSee('carol@example.com');

        $this->assertDatabaseHas('household_invitations', [
            'email' => 'carol@example.com',
        ]);

        Notification::assertSentOnDemand(HouseholdInvitationNotification::class);
    }

    public function test_it_does_not_show_the_invite_form_to_a_member(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create(['email' => 'bob@example.com']);

        $this->createHouseholdWithMember($owner, $member, 'Casa Ada');

        Livewire::actingAs($member)
            ->test(ManageHousehold::class)
            ->assertSet('isOwner', false)
            ->assertDontSee('Invitar');
    }

    public function test_it_lets_a_member_leave_the_household(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create(['email' => 'bob@example.com']);

        $this->createHouseholdWithMember($owner, $member, 'Casa Ada');

        Livewire::actingAs($member)
            ->test(ManageHousehold::class)
            ->assertSee('Salir del hogar')
            ->call('askToLeave')
            ->assertSet('confirmingLeave', true)
            ->assertSee('¿Seguro que quieres salir')
            ->call('leave')
            ->assertHasNoErrors()
            ->assertSet('confirmingLeave', false)
            ->assertSet('status', 'Has salido del hogar.')
            ->assertSet('hasHousehold', false)
            ->assertSee('Crear hogar');

        $this->assertDatabaseMissing('household_members', [
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('household_members', [
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_it_dissolves_the_household_when_the_sole_owner_leaves(): void
    {
        $owner = User::factory()->create(['name' => 'Ada Lovelace']);

        Livewire::actingAs($owner)
            ->test(ManageHousehold::class)
            ->set('name', 'Casa Ada')
            ->call('create')
            ->call('askToLeave')
            ->call('leave')
            ->assertHasNoErrors()
            ->assertSet('status', 'Has salido del hogar.')
            ->assertSet('hasHousehold', false)
            ->assertSee('Crear hogar');

        $this->assertDatabaseMissing('households', ['name' => 'Casa Ada']);
        $this->assertDatabaseMissing('household_members', [
            'user_id' => $owner->id,
        ]);
    }

    public function test_it_transfers_ownership_when_the_owner_leaves_with_another_member(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create(['email' => 'bob@example.com']);

        $this->createHouseholdWithMember($owner, $member, 'Casa Ada');

        Livewire::actingAs($owner)
            ->test(ManageHousehold::class)
            ->call('askToLeave')
            ->call('leave')
            ->assertHasNoErrors()
            ->assertSet('status', 'Has salido del hogar.')
            ->assertSet('hasHousehold', false);

        $this->assertDatabaseMissing('household_members', [
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('household_members', [
            'user_id' => $member->id,
            'role' => 'owner',
        ]);
        $this->assertDatabaseHas('households', ['name' => 'Casa Ada']);
    }

    public function test_it_lets_the_owner_expel_a_member(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create([
            'name' => 'Bob Member',
            'email' => 'bob@example.com',
        ]);

        $this->createHouseholdWithMember($owner, $member, 'Casa Ada');

        Livewire::actingAs($owner)
            ->test(ManageHousehold::class)
            ->assertSee('Expulsar')
            ->call('askToExpel', $member->id)
            ->assertSet('confirmingExpelUserId', $member->id)
            ->assertSee('¿Seguro que quieres expulsar a Bob Member?')
            ->call('expel')
            ->assertHasNoErrors()
            ->assertSet('confirmingExpelUserId', null)
            ->assertSet('status', 'Miembro expulsado.')
            ->assertDontSee('Bob Member');

        $this->assertDatabaseMissing('household_members', [
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('household_members', [
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
    }

    public function test_it_does_not_show_expel_to_a_member(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create(['email' => 'bob@example.com']);

        $this->createHouseholdWithMember($owner, $member, 'Casa Ada');

        Livewire::actingAs($member)
            ->test(ManageHousehold::class)
            ->assertDontSee('Expulsar');
    }

    private function createHouseholdWithMember(User $owner, User $member, string $name): void
    {
        Livewire::actingAs($owner)
            ->test(ManageHousehold::class)
            ->set('name', $name)
            ->call('create')
            ->set('inviteEmail', $member->email)
            ->call('invite');

        $token = $this->lastInvitationToken();

        auth()->logout();

        Livewire::actingAs($member)
            ->test(AcceptInvitation::class, ['token' => $token])
            ->call('join')
            ->assertRedirect(route('household'));

        auth()->logout();
    }

    private function lastInvitationToken(): string
    {
        $token = null;

        Notification::assertSentOnDemand(
            HouseholdInvitationNotification::class,
            function (HouseholdInvitationNotification $notification) use (&$token): bool {
                $token = $notification->plainToken;

                return true;
            },
        );

        $this->assertNotNull($token);

        return $token;
    }
}
