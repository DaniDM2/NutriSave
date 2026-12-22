<?php

declare(strict_types=1);

namespace App\Domain\Profile\Contracts;

use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;

interface PendingScaleReadingStore
{
    public function put(UserId $userId, PendingScaleReading $reading): void;

    public function find(UserId $userId): ?PendingScaleReading;

    public function forget(UserId $userId): void;
}
