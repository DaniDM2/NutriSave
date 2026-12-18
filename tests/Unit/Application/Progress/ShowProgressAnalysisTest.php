<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Progress;

use App\Application\Progress\ShowProgressAnalysis;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\CompositionDelta;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Progress\ValueObjects\WeightDelta;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;

class ShowProgressAnalysisTest extends TestCase
{
    private InMemoryBodySnapshotRepository $snapshots;

    private InMemoryProgressAnalysisRepository $analyses;

    protected function setUp(): void
    {
        $this->snapshots = new InMemoryBodySnapshotRepository;
        $this->analyses = new InMemoryProgressAnalysisRepository;
    }

    public function test_it_returns_null_when_the_snapshot_is_unknown(): void
    {
        $this->assertNull($this->useCase()->handle(new UserId(1), new BodySnapshotId(1)));
    }

    public function test_it_returns_null_when_the_snapshot_belongs_to_someone_else(): void
    {
        $snapshot = $this->seedSnapshot(new UserId(2), 80.0, new DateTimeImmutable('2026-12-18 10:00:00'));
        $this->saveReady($snapshot, 'Peso estable.', 'Mantén el plan.');

        $this->assertNull($this->useCase()->handle(new UserId(1), $snapshot->id ?? new BodySnapshotId(1)));
    }

    public function test_it_returns_null_when_the_analysis_is_not_persisted_yet(): void
    {
        $snapshot = $this->seedSnapshot(new UserId(1), 80.0, new DateTimeImmutable('2026-12-18 10:00:00'));

        $this->assertNull($this->useCase()->handle(new UserId(1), $snapshot->id ?? new BodySnapshotId(1)));
    }

    public function test_it_returns_a_ready_first_analysis_without_deltas(): void
    {
        $userId = new UserId(1);
        $snapshot = $this->seedSnapshot($userId, 80.0, new DateTimeImmutable('2026-12-18 10:00:00'));
        $this->saveReady($snapshot, 'Peso estable.', 'Mantén el plan.');

        $view = $this->useCase()->handle($userId, $snapshot->id ?? new BodySnapshotId(1));

        $this->assertNotNull($view);
        $this->assertSame($snapshot->id?->value, $view->bodySnapshotId->value);
        $this->assertSame(ProgressAnalysisStatus::Ready, $view->status);
        $this->assertSame('Peso estable.', $view->summary);
        $this->assertSame('Mantén el plan.', $view->recommendation);
        $this->assertNull($view->weightDeltaKg);
        $this->assertNull($view->bodyFatDelta);
        $this->assertNull($view->muscleDelta);
        $this->assertNull($view->waterDelta);
    }

    public function test_it_returns_a_failed_analysis_with_php_deltas(): void
    {
        $userId = new UserId(1);
        $previous = $this->seedSnapshot($userId, 81.2, new DateTimeImmutable('2026-12-11 10:00:00'));
        $snapshot = $this->seedSnapshot($userId, 80.0, new DateTimeImmutable('2026-12-18 10:00:00'));
        $this->analyses->save(new ProgressAnalysis(
            $userId,
            $snapshot->id ?? new BodySnapshotId(1),
            $previous->id,
            null,
            null,
            new WeightDelta(-1.2),
            new CompositionDelta(-0.4),
            new CompositionDelta(0.3),
            new CompositionDelta(0.5),
            ProgressAnalysisStatus::Failed,
        ));

        $view = $this->useCase()->handle($userId, $snapshot->id ?? new BodySnapshotId(1));

        $this->assertNotNull($view);
        $this->assertSame(ProgressAnalysisStatus::Failed, $view->status);
        $this->assertNull($view->summary);
        $this->assertNull($view->recommendation);
        $this->assertSame(-1.2, $view->weightDeltaKg);
        $this->assertSame(-0.4, $view->bodyFatDelta);
        $this->assertSame(0.3, $view->muscleDelta);
        $this->assertSame(0.5, $view->waterDelta);
    }

    private function useCase(): ShowProgressAnalysis
    {
        return new ShowProgressAnalysis($this->snapshots, $this->analyses);
    }

    private function seedSnapshot(UserId $userId, float $weightKg, DateTimeImmutable $recordedAt): BodySnapshot
    {
        $weight = new Weight($weightKg);

        return $this->snapshots->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            $recordedAt,
        ));
    }

    private function saveReady(BodySnapshot $snapshot, string $summary, string $recommendation): void
    {
        $this->assertNotNull($snapshot->id);

        $this->analyses->save(new ProgressAnalysis(
            $snapshot->userId,
            $snapshot->id,
            null,
            $summary,
            $recommendation,
            null,
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        ));
    }
}
