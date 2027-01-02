<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Mail;

use App\Infrastructure\Mail\LaravelRegistrationCapNotifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class LaravelRegistrationCapNotifierTest extends TestCase
{
    public function test_it_logs_and_does_not_throw_when_sending_fails(): void
    {
        Log::spy();
        Notification::partialMock()
            ->shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('mail down'));

        (new LaravelRegistrationCapNotifier)->notify('owner@example.com', 22);

        Log::shouldHaveReceived('error')->once();
    }
}
