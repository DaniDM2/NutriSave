<?php

declare(strict_types=1);

namespace App\Infrastructure\Config;

use App\Domain\Shared\Contracts\RegistrationCapNotifyRecipient;

final class LaravelRegistrationCapNotifyRecipient implements RegistrationCapNotifyRecipient
{
    public function email(): ?string
    {
        $email = trim((string) config('auth.max_users_notify_email', ''));

        return $email === '' ? null : $email;
    }
}
