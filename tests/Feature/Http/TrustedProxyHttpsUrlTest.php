<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class TrustedProxyHttpsUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_https_urls_when_the_proxy_forwards_https(): void
    {
        $this->withHeaders($this->httpsProxyHeaders())
            ->get('http://nutrisave.danidm2.dev/login')
            ->assertOk();

        $this->assertTrue(request()->secure());
        $this->assertSame('https://nutrisave.danidm2.dev/login', url('/login'));
        $this->assertSame('https://nutrisave.danidm2.dev/login', route('login'));
    }

    public function test_it_keeps_http_urls_when_the_proxy_does_not_forward_https(): void
    {
        $this->get('http://nutrisave.danidm2.dev/login')
            ->assertOk();

        $this->assertFalse(request()->secure());
        $this->assertSame('http://nutrisave.danidm2.dev/login', url('/login'));
    }

    public function test_it_keeps_the_request_host_when_the_proxy_only_forwards_https(): void
    {
        $this->withHeaders([
            'Host' => 'nutrisave.danidm2.dev',
            'X-Forwarded-Proto' => 'https',
        ])
            ->get('http://nutrisave.danidm2.dev/login')
            ->assertOk();

        $this->assertTrue(request()->secure());
        $this->assertSame('nutrisave.danidm2.dev', request()->getHost());
        $this->assertSame('https://nutrisave.danidm2.dev/login', url('/login'));
        $this->assertSame('https://nutrisave.danidm2.dev/login', route('login'));
    }

    public function test_it_redirects_guests_to_an_absolute_https_login_url(): void
    {
        $this->withHeaders($this->httpsProxyHeaders())
            ->get('http://nutrisave.danidm2.dev/')
            ->assertRedirect('https://nutrisave.danidm2.dev/login');
    }

    public function test_it_puts_https_on_the_password_reset_link_when_the_proxy_forwards_https(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->withHeaders($this->httpsProxyHeaders())
            ->get('http://nutrisave.danidm2.dev/forgot-password')
            ->assertOk();

        Password::sendResetLink(['email' => $user->email]);

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use ($user): bool {
                $resetUrl = $notification->toMail($user)->actionUrl;

                $this->assertIsString($resetUrl);
                $this->assertStringStartsWith('https://nutrisave.danidm2.dev/reset-password/', $resetUrl);

                return true;
            },
        );
    }

    /**
     * @return array<string, string>
     */
    private function httpsProxyHeaders(): array
    {
        return [
            'Host' => 'nutrisave.danidm2.dev',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'nutrisave.danidm2.dev',
            'X-Forwarded-Port' => '443',
        ];
    }
}
