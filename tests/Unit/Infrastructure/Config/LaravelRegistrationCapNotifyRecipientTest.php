<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Config;

use App\Infrastructure\Config\LaravelRegistrationCapNotifyRecipient;
use Tests\TestCase;

class LaravelRegistrationCapNotifyRecipientTest extends TestCase
{
    public function test_it_returns_the_configured_email(): void
    {
        config(['auth.max_users_notify_email' => 'owner@example.com']);

        $this->assertSame('owner@example.com', (new LaravelRegistrationCapNotifyRecipient)->email());
    }

    public function test_it_returns_null_when_the_email_is_empty(): void
    {
        config(['auth.max_users_notify_email' => '']);

        $this->assertNull((new LaravelRegistrationCapNotifyRecipient)->email());
    }
}
