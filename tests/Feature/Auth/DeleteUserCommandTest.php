<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Application\Household\CreateHousehold;
use App\Application\Profile\CreateProfile;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Shared\ValueObjects\UserId;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeleteUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_the_user_and_cascaded_profile(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        $this->app->make(CreateProfile::class)->handle(
            new UserId((int) $user->id),
            'female',
            '1990-01-15',
            165,
            'moderate',
            [],
            'maintain',
            7,
        );

        $this->artisan('nutrisave:delete-user', ['email' => 'ada@example.com'])
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_it_removes_a_household_member_and_keeps_the_owner(): void
    {
        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create(['email' => 'bob@example.com']);
        $this->householdWithMember($owner, $member);

        $this->artisan('nutrisave:delete-user', ['email' => 'bob@example.com'])
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'bob@example.com']);
        $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
        $this->assertDatabaseHas('household_members', ['user_id' => $owner->id]);
        $this->assertDatabaseMissing('household_members', ['user_id' => $member->id]);
        $this->assertDatabaseCount('households', 1);
    }

    public function test_it_dissolves_the_household_when_deleting_the_sole_owner(): void
    {
        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $this->app->make(CreateHousehold::class)->handle(new UserId((int) $owner->id), 'Casa Ada');

        $this->artisan('nutrisave:delete-user', ['email' => 'ada@example.com'])
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);
        $this->assertDatabaseCount('households', 0);
        $this->assertDatabaseCount('household_members', 0);
    }

    public function test_it_refuses_to_delete_an_owner_while_other_members_remain(): void
    {
        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $member = User::factory()->create(['email' => 'bob@example.com']);
        $this->householdWithMember($owner, $member);

        $this->artisan('nutrisave:delete-user', ['email' => 'ada@example.com'])
            ->expectsOutputToContain('titular')
            ->assertFailed();

        $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
        $this->assertDatabaseCount('household_members', 2);
    }

    public function test_it_fails_when_the_email_is_unknown(): void
    {
        $this->artisan('nutrisave:delete-user', ['email' => 'missing@example.com'])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_allows_registration_again_after_deleting_a_user_at_the_cap(): void
    {
        config(['auth.max_users' => 1]);
        User::factory()->create(['email' => 'ada@example.com']);

        $this->artisan('nutrisave:delete-user', ['email' => 'ada@example.com'])
            ->assertSuccessful();

        Livewire::test(Register::class)
            ->set('name', 'Bob')
            ->set('email', 'bob@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'bob@example.com']);
        $this->assertDatabaseCount('users', 1);
    }

    private function householdWithMember(User $owner, User $member): void
    {
        $this->app->make(CreateHousehold::class)->handle(new UserId((int) $owner->id), 'Casa Ada');
        $households = $this->app->make(HouseholdRepository::class);
        $household = $households->findByUserId(new UserId((int) $owner->id));
        $this->assertNotNull($household);
        $households->save($household->addMember(new UserId((int) $member->id)));
    }
}
