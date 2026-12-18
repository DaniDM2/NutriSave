<?php

declare(strict_types=1);

namespace App\Application\Progress;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;

final readonly class ProgressAnalysisView
{
    public function __construct(
        public BodySnapshotId $bodySnapshotId,
        public ProgressAnalysisStatus $status,
        public ?string $summary,
        public ?string $recommendation,
        public ?float $weightDeltaKg,
        public ?float $bodyFatDelta,
        public ?float $muscleDelta,
        public ?float $waterDelta,
    ) {}

    public static function fromAnalysis(ProgressAnalysis $analysis): self
    {
        return new self(
            $analysis->bodySnapshotId,
            $analysis->status,
            $analysis->summary,
            $analysis->recommendation,
            $analysis->weightDelta?->kilograms,
            $analysis->bodyFatDelta?->value,
            $analysis->muscleDelta?->value,
            $analysis->waterDelta?->value,
        );
    }
}
