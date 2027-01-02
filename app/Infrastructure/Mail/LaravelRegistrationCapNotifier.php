<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

use App\Domain\Shared\Contracts\RegistrationCapNotifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class LaravelRegistrationCapNotifier implements RegistrationCapNotifier
{
    public function notify(string $email, int $maxUsers): void
    {
        try {
            Notification::route('mail', $email)
                ->notify(new RegistrationCapReachedNotification($maxUsers));
        } catch (Throwable $exception) {
            Log::error('No se pudo avisar del cupo de usuarios.', [
                'email' => $email,
                'max_users' => $maxUsers,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
