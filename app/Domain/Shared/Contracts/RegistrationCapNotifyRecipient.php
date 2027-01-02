<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

interface RegistrationCapNotifyRecipient
{
    public function email(): ?string;
}
