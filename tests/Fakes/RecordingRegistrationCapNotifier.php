<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Shared\Contracts\RegistrationCapNotifier;

final class RecordingRegistrationCapNotifier implements RegistrationCapNotifier
{
    /** @var list<array{email: string, maxUsers: int}> */
    public array $sent = [];

    public function notify(string $email, int $maxUsers): void
    {
        $this->sent[] = [
            'email' => $email,
            'maxUsers' => $maxUsers,
        ];
    }
}
