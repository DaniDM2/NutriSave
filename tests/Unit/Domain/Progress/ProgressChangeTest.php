<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Progress;

use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\CompositionPercent;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\ProgressChange;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ProgressChangeTest extends TestCase
{
    public function test_it_has_no_deltas_without_a_previous_snapshot(): void
    {
        $change = ProgressChange::between($this->snapshot(10, 80.0, 18.5, 42.0, 55.0), null);

        $this->assertNull($change->previousBodySnapshotId);
        $this->assertNull($change->weightDelta);
        $this->assertNull($change->bodyFatDelta);
        $this->assertNull($change->muscleDelta);
        $this->assertNull($change->waterDelta);
    }

    public function test_it_computes_weight_and_composition_deltas_in_php(): void
    {
        $previous = $this->snapshot(9, 81.2, 18.9, 41.7, 54.6);
        $current = $this->snapshot(10, 80.0, 18.5, 42.0, 55.1);

        $change = ProgressChange::between($current, $previous);

        $this->assertSame(9, $change->previousBodySnapshotId?->value);
        $this->assertSame(-1.2, $change->weightDelta?->kilograms);
        $this->assertSame(-0.4, $change->bodyFatDelta?->value);
        $this->assertSame(0.3, $change->muscleDelta?->value);
        $this->assertSame(0.5, $change->waterDelta?->value);
    }

    public function test_it_leaves_a_composition_delta_null_when_either_percent_is_missing(): void
    {
        $previous = $this->snapshot(9, 81.2, 18.9, null, 54.6);
        $current = $this->snapshot(10, 80.0, null, 42.0, 55.1);

        $change = ProgressChange::between($current, $previous);

        $this->assertSame(-1.2, $change->weightDelta?->kilograms);
        $this->assertNull($change->bodyFatDelta);
        $this->assertNull($change->muscleDelta);
        $this->assertSame(0.5, $change->waterDelta?->value);
    }

    private function snapshot(
        int $id,
        float $weightKg,
        ?float $bodyFat,
        ?float $muscle,
        ?float $water,
    ): BodySnapshot {
        $weight = new Weight($weightKg);

        return new BodySnapshot(
            new UserId(1),
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            new DateTimeImmutable('2026-12-08 08:00:00'),
            $bodyFat === null ? null : new CompositionPercent($bodyFat),
            $muscle === null ? null : new CompositionPercent($muscle),
            $water === null ? null : new CompositionPercent($water),
            new BodySnapshotId($id),
        );
    }
}
