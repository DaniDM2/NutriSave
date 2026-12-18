<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Progress;

use App\Application\Progress\ListProgressAnalyses;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;

class ListProgressAnalysesTest extends TestCase
{
    private InMemoryBodySnapshotRepository $snapshots;

    private InMemoryProgressAnalysisRepository $analyses;

    protected function setUp(): void
    {
        $this->snapshots = new InMemoryBodySnapshotRepository;
        $this->analyses = new InMemoryProgressAnalysisRepository;
    }

    public function test_it_returns_an_empty_list_when_the_user_has_no_analyses(): void
    {
        $this->assertSame([], $this->useCase()->handle(new UserId(1)));
    }

    public function test_it_returns_the_actor_analyses_newest_snapshot_first_and_skips_pending(): void
    {
        $userId = new UserId(1);
        $older = $this->seedSnapshot($userId, 82.0, new DateTimeImmutable('2026-12-01 10:00:00'));
        $newer = $this->seedSnapshot($userId, 80.0, new DateTimeImmutable('2026-12-18 10:00:00'));
        $pending = $this->seedSnapshot($userId, 79.5, new DateTimeImmutable('2026-12-19 10:00:00'));
        $other = $this->seedSnapshot(new UserId(2), 70.0, new DateTimeImmutable('2026-12-18 11:00:00'));
        $this->saveReady($older, 'Bajaste un poco.', 'Sigue igual.');
        $this->saveReady($newer, 'Peso estable.', 'Mantén el plan.');
        $this->saveReady($other, 'Otro usuario.', 'No mostrar.');

        $views = $this->useCase()->handle($userId);

        $this->assertCount(2, $views);
        $this->assertSame($newer->id?->value, $views[0]->bodySnapshotId->value);
        $this->assertSame('Peso estable.', $views[0]->summary);
        $this->assertSame($older->id?->value, $views[1]->bodySnapshotId->value);
        $this->assertSame('Bajaste un poco.', $views[1]->summary);
        $this->assertNotSame($pending->id?->value, $views[0]->bodySnapshotId->value);
    }

    public function test_it_includes_a_failed_analysis(): void
    {
        $userId = new UserId(1);
        $snapshot = $this->seedSnapshot($userId, 80.0, new DateTimeImmutable('2026-12-18 10:00:00'));
        $this->assertNotNull($snapshot->id);
        $this->analyses->save(new ProgressAnalysis(
            $userId,
            $snapshot->id,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            ProgressAnalysisStatus::Failed,
        ));

        $views = $this->useCase()->handle($userId);

        $this->assertCount(1, $views);
        $this->assertSame(ProgressAnalysisStatus::Failed, $views[0]->status);
        $this->assertNull($views[0]->summary);
    }

    private function useCase(): ListProgressAnalyses
    {
        return new ListProgressAnalyses($this->snapshots, $this->analyses);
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
