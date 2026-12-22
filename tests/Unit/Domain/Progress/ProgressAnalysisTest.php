<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Progress;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Exceptions\IncompleteReadyProgressAnalysis;
use App\Domain\Progress\Exceptions\InvalidPreviousBodySnapshot;
use App\Domain\Progress\Exceptions\InvalidProgressRecommendation;
use App\Domain\Progress\Exceptions\InvalidProgressSummary;
use App\Domain\Progress\Exceptions\ProgressDeltasWithoutPreviousSnapshot;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\CompositionDelta;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Progress\ValueObjects\ProgressAnalysisId;
use App\Domain\Progress\ValueObjects\WeightDelta;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class ProgressAnalysisTest extends TestCase
{
    public function test_it_accepts_a_ready_first_snapshot_without_previous_or_deltas(): void
    {
        $analysis = $this->firstSnapshot();

        $this->assertNull($analysis->id);
        $this->assertSame(1, $analysis->userId->value);
        $this->assertSame(10, $analysis->bodySnapshotId->value);
        $this->assertNull($analysis->previousBodySnapshotId);
        $this->assertSame('Peso estable.', $analysis->summary);
        $this->assertSame('Mantén el plan.', $analysis->recommendation);
        $this->assertNull($analysis->weightDelta);
        $this->assertNull($analysis->bodyFatDelta);
        $this->assertNull($analysis->muscleDelta);
        $this->assertNull($analysis->waterDelta);
        $this->assertSame(ProgressAnalysisStatus::Ready, $analysis->status);
    }

    public function test_it_accepts_a_ready_follow_up_with_deltas(): void
    {
        $analysis = $this->followUp();

        $this->assertSame(9, $analysis->previousBodySnapshotId?->value);
        $this->assertSame(-1.2, $analysis->weightDelta?->kilograms);
        $this->assertSame(-0.4, $analysis->bodyFatDelta?->value);
        $this->assertSame(0.3, $analysis->muscleDelta?->value);
        $this->assertNull($analysis->waterDelta);
    }

    public function test_it_accepts_a_failed_analysis_without_texts(): void
    {
        $analysis = $this->followUp(
            status: ProgressAnalysisStatus::Failed,
            summary: null,
            recommendation: null,
        );

        $this->assertSame(ProgressAnalysisStatus::Failed, $analysis->status);
        $this->assertNull($analysis->summary);
        $this->assertNull($analysis->recommendation);
        $this->assertSame(-1.2, $analysis->weightDelta?->kilograms);
    }

    public function test_it_trims_summary_and_recommendation(): void
    {
        $analysis = $this->firstSnapshot(
            summary: '  Peso estable.  ',
            recommendation: '  Mantén el plan.  ',
        );

        $this->assertSame('Peso estable.', $analysis->summary);
        $this->assertSame('Mantén el plan.', $analysis->recommendation);
    }

    public function test_it_copies_the_analysis_when_postgres_assigns_an_id(): void
    {
        $analysis = $this->firstSnapshot()->withId(new ProgressAnalysisId(4));

        $this->assertSame(4, $analysis->id?->value);
        $this->assertSame(ProgressAnalysisStatus::Ready, $analysis->status);
        $this->assertSame('Peso estable.', $analysis->summary);
    }

    public function test_it_rejects_a_ready_analysis_without_summary(): void
    {
        $this->expectException(IncompleteReadyProgressAnalysis::class);

        $this->firstSnapshot(summary: null);
    }

    public function test_it_rejects_a_ready_analysis_without_recommendation(): void
    {
        $this->expectException(IncompleteReadyProgressAnalysis::class);

        $this->firstSnapshot(recommendation: null);
    }

    public function test_it_rejects_a_blank_summary(): void
    {
        $this->expectException(InvalidProgressSummary::class);

        $this->firstSnapshot(summary: '   ');
    }

    public function test_it_rejects_a_blank_recommendation(): void
    {
        $this->expectException(InvalidProgressRecommendation::class);

        $this->firstSnapshot(recommendation: '  ');
    }

    public function test_it_rejects_the_same_snapshot_as_previous(): void
    {
        $this->expectException(InvalidPreviousBodySnapshot::class);

        new ProgressAnalysis(
            new UserId(1),
            new BodySnapshotId(10),
            new BodySnapshotId(10),
            'Bajaste de peso.',
            'Sigue así.',
            new WeightDelta(-1.2),
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        );
    }

    public function test_it_rejects_deltas_without_a_previous_snapshot(): void
    {
        $this->expectException(ProgressDeltasWithoutPreviousSnapshot::class);

        new ProgressAnalysis(
            new UserId(1),
            new BodySnapshotId(10),
            null,
            'Peso estable.',
            'Mantén el plan.',
            new WeightDelta(-1.2),
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        );
    }

    private function firstSnapshot(
        ?string $summary = 'Peso estable.',
        ?string $recommendation = 'Mantén el plan.',
    ): ProgressAnalysis {
        return new ProgressAnalysis(
            new UserId(1),
            new BodySnapshotId(10),
            null,
            $summary,
            $recommendation,
            null,
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        );
    }

    private function followUp(
        ProgressAnalysisStatus $status = ProgressAnalysisStatus::Ready,
        ?string $summary = 'Bajaste de peso.',
        ?string $recommendation = 'Sigue así.',
    ): ProgressAnalysis {
        return new ProgressAnalysis(
            new UserId(1),
            new BodySnapshotId(10),
            new BodySnapshotId(9),
            $summary,
            $recommendation,
            new WeightDelta(-1.2),
            new CompositionDelta(-0.4),
            new CompositionDelta(0.3),
            null,
            $status,
        );
    }
}
