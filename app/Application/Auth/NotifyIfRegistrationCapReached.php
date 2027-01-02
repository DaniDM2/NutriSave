<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Shared\Contracts\RegistrationCapNotifier;
use App\Domain\Shared\Contracts\RegistrationCapNotifyRecipient;
use App\Domain\Shared\Contracts\RegistrationLimit;
use App\Domain\Shared\Contracts\UserDirectory;

final readonly class NotifyIfRegistrationCapReached
{
    public function __construct(
        private UserDirectory $users,
        private RegistrationLimit $limit,
        private RegistrationCapNotifyRecipient $recipient,
        private RegistrationCapNotifier $notifier,
    ) {}

    public function handle(): void
    {
        $maxUsers = $this->limit->maxUsers();

        if ($maxUsers < 1) {
            return;
        }

        $email = $this->recipient->email();

        if ($email === null) {
            return;
        }

        if ($this->users->count() < $maxUsers) {
            return;
        }

        $this->notifier->notify($email, $maxUsers);
    }
}
