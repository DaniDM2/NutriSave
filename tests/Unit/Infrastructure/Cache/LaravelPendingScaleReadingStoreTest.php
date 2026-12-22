<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache;

use App\Domain\Profile\PendingScaleReadingStatus;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Cache\LaravelPendingScaleReadingStore;
use Tests\TestCase;

class LaravelPendingScaleReadingStoreTest extends TestCase
{
    public function test_it_round_trips_a_ready_reading(): void
    {
        $store = $this->app->make(LaravelPendingScaleReadingStore::class);
        $userId = new UserId(1);
        $reading = PendingScaleReading::ready(80.0, 18.5, 42.0, 55.1);

        $store->put($userId, $reading);

        $found = $store->find($userId);
        $this->assertNotNull($found);
        $this->assertSame(PendingScaleReadingStatus::Ready, $found->status);
        $this->assertSame(80.0, $found->weightKg);
        $this->assertSame(18.5, $found->bodyFat);
        $this->assertSame(42.0, $found->muscle);
        $this->assertSame(55.1, $found->water);
    }

    public function test_it_forgets_a_reading(): void
    {
        $store = $this->app->make(LaravelPendingScaleReadingStore::class);
        $userId = new UserId(1);
        $store->put($userId, PendingScaleReading::failed());

        $store->forget($userId);

        $this->assertNull($store->find($userId));
    }
}
