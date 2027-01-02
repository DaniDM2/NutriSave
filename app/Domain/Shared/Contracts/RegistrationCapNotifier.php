<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

interface RegistrationCapNotifier
{
    public function notify(string $email, int $maxUsers): void;
}
