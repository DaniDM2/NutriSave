<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;

final class InMemoryPendingScaleReadingStore implements PendingScaleReadingStore
{
    /** @var array<int, PendingScaleReading> */
    private array $readings = [];

    public function put(UserId $userId, PendingScaleReading $reading): void
    {
        $this->readings[$userId->value] = $reading;
    }

    public function find(UserId $userId): ?PendingScaleReading
    {
        return $this->readings[$userId->value] ?? null;
    }

    public function forget(UserId $userId): void
    {
        unset($this->readings[$userId->value]);
    }
}
