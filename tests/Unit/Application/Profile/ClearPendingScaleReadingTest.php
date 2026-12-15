<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Profile;

use App\Application\Profile\ClearPendingScaleReading;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryPendingScaleReadingStore;

class ClearPendingScaleReadingTest extends TestCase
{
    public function test_it_forgets_the_pending_reading(): void
    {
        $store = new InMemoryPendingScaleReadingStore;
        $userId = new UserId(1);
        $store->put($userId, PendingScaleReading::failed());

        (new ClearPendingScaleReading($store))->handle($userId);

        $this->assertNull($store->find($userId));
    }
}
