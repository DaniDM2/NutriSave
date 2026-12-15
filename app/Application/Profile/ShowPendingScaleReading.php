<?php

declare(strict_types=1);

namespace App\Application\Profile;

use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ShowPendingScaleReading
{
    public function __construct(
        private PendingScaleReadingStore $store,
    ) {}

    public function handle(UserId $userId): ?PendingScaleReading
    {
        return $this->store->find($userId);
    }
}
