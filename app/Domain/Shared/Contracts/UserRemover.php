<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

use App\Domain\Shared\ValueObjects\UserId;

interface UserRemover
{
    public function delete(UserId $id): void;
}
