<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

interface RegistrationLimit
{
    public function maxUsers(): int;
}
