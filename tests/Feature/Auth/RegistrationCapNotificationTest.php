<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Infrastructure\Mail\RegistrationCapReachedNotification;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class RegistrationCapNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_notifies_the_configured_email_when_registration_fills_the_cap(): void
    {
        Notification::fake();
        config([
            'auth.max_users' => 2,
            'auth.max_users_notify_email' => 'owner@example.com',
        ]);
        User::factory()->create();

        Livewire::test(Register::class)
            ->set('name', 'Ada Lovelace')
            ->set('email', 'ada@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register')
            ->assertHasNoErrors();

        Notification::assertSentOnDemand(
            RegistrationCapReachedNotification::class,
            function (RegistrationCapReachedNotification $notification, array $channels, object $notifiable): bool {
                return $notifiable->routes['mail'] === 'owner@example.com'
                    && $notification->maxUsers === 2;
            },
        );
    }

    public function test_it_does_not_notify_when_registration_stays_under_the_cap(): void
    {
        Notification::fake();
        config([
            'auth.max_users' => 3,
            'auth.max_users_notify_email' => 'owner@example.com',
        ]);
        User::factory()->create();

        Livewire::test(Register::class)
            ->set('name', 'Ada Lovelace')
            ->set('email', 'ada@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register')
            ->assertHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_it_does_not_notify_when_the_closed_register_page_is_visited(): void
    {
        Notification::fake();
        config([
            'auth.max_users' => 1,
            'auth.max_users_notify_email' => 'owner@example.com',
        ]);
        User::factory()->create();

        $this->get(route('register'))->assertOk();

        Notification::assertNothingSent();
    }

    public function test_it_does_not_notify_when_a_blocked_registration_is_attempted(): void
    {
        Notification::fake();
        config([
            'auth.max_users' => 1,
            'auth.max_users_notify_email' => 'owner@example.com',
        ]);
        User::factory()->create(['email' => 'owner-user@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/register');

        Notification::assertNothingSent();
    }

    public function test_it_keeps_the_registration_when_the_cap_notification_fails(): void
    {
        config([
            'auth.max_users' => 1,
            'auth.max_users_notify_email' => 'owner@example.com',
        ]);

        Log::spy();
        Notification::partialMock()
            ->shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('mail down'));

        $this->post('/register', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(config('fortify.home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);
    }
}
