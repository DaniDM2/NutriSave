<?php

declare(strict_types=1);

namespace App\Domain\Profile\ValueObjects;

use App\Domain\Profile\SnapshotCadence;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;

final readonly class BodySnapshot
{
    public function __construct(
        public UserId $userId,
        public Weight $weight,
        public BodyMassIndex $bmi,
        public DateTimeImmutable $recordedAt,
        public ?CompositionPercent $bodyFat = null,
        public ?CompositionPercent $muscle = null,
        public ?CompositionPercent $water = null,
        public ?BodySnapshotId $id = null,
    ) {}

    public static function create(
        UserId $userId,
        Weight $weight,
        BodyMassIndex $bmi,
        DateTimeImmutable $recordedAt,
        ?CompositionPercent $bodyFat = null,
        ?CompositionPercent $muscle = null,
        ?CompositionPercent $water = null,
    ): self {
        return new self(
            $userId,
            $weight,
            $bmi,
            $recordedAt,
            $bodyFat,
            $muscle,
            $water,
        );
    }

    public function withId(BodySnapshotId $id): self
    {
        return new self(
            $this->userId,
            $this->weight,
            $this->bmi,
            $this->recordedAt,
            $this->bodyFat,
            $this->muscle,
            $this->water,
            $id,
        );
    }

    public function isStale(SnapshotCadence $cadence, DateTimeImmutable $now): bool
    {
        return $this->recordedAt->modify('+'.$cadence->value.' days') <= $now;
    }
}
