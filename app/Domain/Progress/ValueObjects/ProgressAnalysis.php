<?php

declare(strict_types=1);

namespace App\Domain\Progress\ValueObjects;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Exceptions\IncompleteReadyProgressAnalysis;
use App\Domain\Progress\Exceptions\InvalidPreviousBodySnapshot;
use App\Domain\Progress\Exceptions\InvalidProgressRecommendation;
use App\Domain\Progress\Exceptions\InvalidProgressSummary;
use App\Domain\Progress\Exceptions\ProgressDeltasWithoutPreviousSnapshot;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ProgressAnalysis
{
    public ?string $summary;

    public ?string $recommendation;

    public function __construct(
        public UserId $userId,
        public BodySnapshotId $bodySnapshotId,
        public ?BodySnapshotId $previousBodySnapshotId,
        ?string $summary,
        ?string $recommendation,
        public ?WeightDelta $weightDelta,
        public ?CompositionDelta $bodyFatDelta,
        public ?CompositionDelta $muscleDelta,
        public ?CompositionDelta $waterDelta,
        public ProgressAnalysisStatus $status,
        public ?ProgressAnalysisId $id = null,
    ) {
        if ($previousBodySnapshotId !== null && $previousBodySnapshotId->value === $bodySnapshotId->value) {
            throw new InvalidPreviousBodySnapshot;
        }

        $this->summary = $this->normalizedText($summary, InvalidProgressSummary::class);
        $this->recommendation = $this->normalizedText($recommendation, InvalidProgressRecommendation::class);

        if ($status === ProgressAnalysisStatus::Ready && ($this->summary === null || $this->recommendation === null)) {
            throw new IncompleteReadyProgressAnalysis;
        }

        if ($previousBodySnapshotId === null && $this->hasDeltas()) {
            throw new ProgressDeltasWithoutPreviousSnapshot;
        }
    }

    public function withId(ProgressAnalysisId $id): self
    {
        return new self(
            $this->userId,
            $this->bodySnapshotId,
            $this->previousBodySnapshotId,
            $this->summary,
            $this->recommendation,
            $this->weightDelta,
            $this->bodyFatDelta,
            $this->muscleDelta,
            $this->waterDelta,
            $this->status,
            $id,
        );
    }

    /**
     * @param  class-string<InvalidProgressSummary|InvalidProgressRecommendation>  $invalid
     */
    private function normalizedText(?string $value, string $invalid): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new $invalid;
        }

        return $trimmed;
    }

    private function hasDeltas(): bool
    {
        return $this->weightDelta !== null
            || $this->bodyFatDelta !== null
            || $this->muscleDelta !== null
            || $this->waterDelta !== null;
    }
}
