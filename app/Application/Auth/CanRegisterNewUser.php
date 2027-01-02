<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Shared\Contracts\RegistrationLimit;
use App\Domain\Shared\Contracts\UserDirectory;

final readonly class CanRegisterNewUser
{
    public function __construct(
        private UserDirectory $users,
        private RegistrationLimit $limit,
    ) {}

    public function handle(): bool
    {
        $maxUsers = $this->limit->maxUsers();

        if ($maxUsers < 1) {
            return true;
        }

        return $this->users->count() < $maxUsers;
    }
}
