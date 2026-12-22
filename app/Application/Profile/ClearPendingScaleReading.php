<?php

declare(strict_types=1);

namespace App\Application\Profile;

use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ClearPendingScaleReading
{
    public function __construct(
        private PendingScaleReadingStore $store,
    ) {}

    public function handle(UserId $userId): void
    {
        $this->store->forget($userId);
    }
}
