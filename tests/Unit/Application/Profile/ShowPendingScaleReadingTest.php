<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Profile;

use App\Application\Profile\ShowPendingScaleReading;
use App\Domain\Profile\PendingScaleReadingStatus;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryPendingScaleReadingStore;

class ShowPendingScaleReadingTest extends TestCase
{
    public function test_it_returns_null_when_nothing_is_pending(): void
    {
        $reading = (new ShowPendingScaleReading(new InMemoryPendingScaleReadingStore))
            ->handle(new UserId(1));

        $this->assertNull($reading);
    }

    public function test_it_returns_the_pending_reading(): void
    {
        $store = new InMemoryPendingScaleReadingStore;
        $userId = new UserId(1);
        $pending = PendingScaleReading::ready(80.0, 18.5, 42.0, 55.1);
        $store->put($userId, $pending);

        $reading = (new ShowPendingScaleReading($store))->handle($userId);

        $this->assertNotNull($reading);
        $this->assertSame(PendingScaleReadingStatus::Ready, $reading->status);
        $this->assertSame(80.0, $reading->weightKg);
        $this->assertSame(18.5, $reading->bodyFat);
        $this->assertSame(42.0, $reading->muscle);
        $this->assertSame(55.1, $reading->water);
    }
}
