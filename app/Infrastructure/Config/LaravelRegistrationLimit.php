<?php

declare(strict_types=1);

namespace App\Infrastructure\Config;

use App\Domain\Shared\Contracts\RegistrationLimit;

final class LaravelRegistrationLimit implements RegistrationLimit
{
    public function maxUsers(): int
    {
        return max(0, (int) config('auth.max_users', 0));
    }
}
