<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Profile;

use App\Domain\Profile\SnapshotCadence;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\CompositionPercent;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class BodySnapshotTest extends TestCase
{
    public function test_it_creates_a_snapshot_without_a_persisted_id(): void
    {
        $snapshot = $this->snapshot();

        $this->assertNull($snapshot->id);
        $this->assertSame(1, $snapshot->userId->value);
        $this->assertSame(80.0, $snapshot->weight->kilograms);
        $this->assertSame(24.7, $snapshot->bmi->value);
        $this->assertNull($snapshot->bodyFat);
        $this->assertNull($snapshot->muscle);
        $this->assertNull($snapshot->water);
        $this->assertEquals(new DateTimeImmutable('2026-11-23 10:00:00'), $snapshot->recordedAt);
    }

    public function test_it_assigns_a_persisted_id(): void
    {
        $snapshot = $this->snapshot();

        $persisted = $snapshot->withId(new BodySnapshotId(7));

        $this->assertNull($snapshot->id);
        $this->assertSame(7, $persisted->id?->value);
        $this->assertSame(1, $persisted->userId->value);
    }

    public function test_it_accepts_optional_composition(): void
    {
        $snapshot = $this->snapshot(
            bodyFat: new CompositionPercent(18.5),
            muscle: new CompositionPercent(42.0),
            water: new CompositionPercent(55.1),
        );

        $this->assertSame(18.5, $snapshot->bodyFat?->value);
        $this->assertSame(42.0, $snapshot->muscle?->value);
        $this->assertSame(55.1, $snapshot->water?->value);
    }

    public function test_it_is_fresh_before_the_cadence_elapses(): void
    {
        $snapshot = $this->snapshot();

        $this->assertFalse($snapshot->isStale(
            SnapshotCadence::Weekly,
            new DateTimeImmutable('2026-11-30 09:59:59'),
        ));
    }

    public function test_it_is_stale_when_the_cadence_elapses(): void
    {
        $snapshot = $this->snapshot();

        $this->assertTrue($snapshot->isStale(
            SnapshotCadence::Weekly,
            new DateTimeImmutable('2026-11-30 10:00:00'),
        ));
    }

    public function test_it_uses_the_profile_cadence_in_days(): void
    {
        $snapshot = $this->snapshot();

        $this->assertFalse($snapshot->isStale(
            SnapshotCadence::Biweekly,
            new DateTimeImmutable('2026-12-07 09:59:59'),
        ));
        $this->assertTrue($snapshot->isStale(
            SnapshotCadence::Biweekly,
            new DateTimeImmutable('2026-12-07 10:00:00'),
        ));
    }

    private function snapshot(
        ?CompositionPercent $bodyFat = null,
        ?CompositionPercent $muscle = null,
        ?CompositionPercent $water = null,
    ): BodySnapshot {
        return BodySnapshot::create(
            new UserId(1),
            new Weight(80.0),
            BodyMassIndex::from(new Height(180), new Weight(80.0)),
            new DateTimeImmutable('2026-11-23 10:00:00'),
            $bodyFat,
            $muscle,
            $water,
        );
    }
}
