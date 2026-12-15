<?php

declare(strict_types=1);

namespace App\Domain\Profile\ValueObjects;

use App\Domain\Profile\PendingScaleReadingStatus;

final readonly class PendingScaleReading
{
    public function __construct(
        public PendingScaleReadingStatus $status,
        public ?float $weightKg = null,
        public ?float $bodyFat = null,
        public ?float $muscle = null,
        public ?float $water = null,
    ) {}

    public static function ready(
        ?float $weightKg,
        ?float $bodyFat,
        ?float $muscle,
        ?float $water,
    ): self {
        return new self(PendingScaleReadingStatus::Ready, $weightKg, $bodyFat, $muscle, $water);
    }

    public static function failed(): self
    {
        return new self(PendingScaleReadingStatus::Failed);
    }
}
