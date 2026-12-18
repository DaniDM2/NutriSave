<?php

declare(strict_types=1);

namespace App\Domain\Progress;

use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\CompositionPercent;
use App\Domain\Progress\ValueObjects\CompositionDelta;
use App\Domain\Progress\ValueObjects\WeightDelta;

final readonly class ProgressChange
{
    public function __construct(
        public ?BodySnapshotId $previousBodySnapshotId,
        public ?WeightDelta $weightDelta,
        public ?CompositionDelta $bodyFatDelta,
        public ?CompositionDelta $muscleDelta,
        public ?CompositionDelta $waterDelta,
    ) {}

    public static function between(BodySnapshot $current, ?BodySnapshot $previous): self
    {
        if ($previous === null) {
            return new self(null, null, null, null, null);
        }

        return new self(
            $previous->id,
            new WeightDelta($current->weight->kilograms - $previous->weight->kilograms),
            self::composition($current->bodyFat, $previous->bodyFat),
            self::composition($current->muscle, $previous->muscle),
            self::composition($current->water, $previous->water),
        );
    }

    private static function composition(?CompositionPercent $current, ?CompositionPercent $previous): ?CompositionDelta
    {
        if ($current === null || $previous === null) {
            return null;
        }

        return new CompositionDelta($current->value - $previous->value);
    }
}
