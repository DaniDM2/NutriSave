<?php

declare(strict_types=1);

namespace Tests\Feature\Persistence;

use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\Exceptions\ProgressAnalysisAlreadyExists;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\CompositionDelta;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Progress\ValueObjects\ProgressAnalysisId;
use App\Domain\Progress\ValueObjects\WeightDelta;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Persistence\Eloquent\EloquentBodySnapshotRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentProgressAnalysisRepository;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentProgressAnalysisRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_inserts_an_analysis_and_returns_the_postgres_id(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $snapshotId = $this->snapshotId($userId);
        $analysis = $this->readyFirst($userId, $snapshotId);

        $saved = $this->repository()->save($analysis);

        $this->assertNull($analysis->id);
        $this->assertNotNull($saved->id);
        $this->assertGreaterThan(0, $saved->id->value);
        $this->assertDatabaseHas('progress_analyses', [
            'id' => $saved->id->value,
            'user_id' => $user->id,
            'body_snapshot_id' => $snapshotId->value,
            'previous_body_snapshot_id' => null,
            'summary' => 'Peso estable.',
            'recommendation' => 'Mantén el plan.',
            'weight_delta_kg' => null,
            'status' => 'ready',
        ]);

        $found = $this->repository()->findByBodySnapshotId($snapshotId);

        $this->assertNotNull($found);
        $this->assertSame($saved->id->value, $found->id?->value);
        $this->assertSame(ProgressAnalysisStatus::Ready, $found->status);
        $this->assertNull($found->previousBodySnapshotId);
    }

    public function test_it_round_trips_a_follow_up_with_nullable_deltas(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $previousId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-01 08:00:00'));
        $currentId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-08 08:00:00'));
        $saved = $this->repository()->save($this->readyFollowUp($userId, $currentId, $previousId));

        $this->assertNotNull($saved->id);
        $found = $this->repository()->findById($saved->id);

        $this->assertNotNull($found);
        $this->assertSame($previousId->value, $found->previousBodySnapshotId?->value);
        $this->assertSame(-1.2, $found->weightDelta?->kilograms);
        $this->assertSame(-0.4, $found->bodyFatDelta?->value);
        $this->assertSame(0.3, $found->muscleDelta?->value);
        $this->assertNull($found->waterDelta);
        $this->assertSame('Bajaste de peso.', $found->summary);
        $this->assertSame('Sigue así.', $found->recommendation);
    }

    public function test_it_rejects_a_second_analysis_for_the_same_snapshot(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $snapshotId = $this->snapshotId($userId);
        $repository = $this->repository();
        $repository->save($this->readyFirst($userId, $snapshotId));

        $this->expectException(ProgressAnalysisAlreadyExists::class);

        $repository->save($this->readyFirst($userId, $snapshotId));
    }

    public function test_it_allows_analyses_for_different_snapshots_of_the_same_user(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $firstId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-01 08:00:00'));
        $secondId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-08 08:00:00'));
        $repository = $this->repository();

        $repository->save($this->readyFirst($userId, $firstId));
        $saved = $repository->save($this->readyFollowUp($userId, $secondId, $firstId));

        $this->assertNotNull($repository->findByBodySnapshotId($firstId));
        $this->assertNotNull($repository->findByBodySnapshotId($secondId));
        $this->assertSame($secondId->value, $saved->bodySnapshotId->value);
        $this->assertDatabaseCount('progress_analyses', 2);
    }

    public function test_it_returns_null_when_the_id_or_snapshot_has_no_analysis(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $snapshotId = $this->snapshotId($userId);
        $saved = $this->repository()->save($this->readyFirst($userId, $snapshotId));

        $this->assertNotNull($saved->id);
        $this->assertNull($this->repository()->findById(new ProgressAnalysisId($saved->id->value + 1)));
        $this->assertNull($this->repository()->findByBodySnapshotId(new BodySnapshotId($snapshotId->value + 1)));
    }

    public function test_it_updates_a_failed_analysis_to_ready(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $previousId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-01 08:00:00'));
        $currentId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-08 08:00:00'));
        $repository = $this->repository();
        $failed = $repository->save($this->failedFollowUp($userId, $currentId, $previousId));
        $this->assertNotNull($failed->id);

        $ready = new ProgressAnalysis(
            $userId,
            $currentId,
            $previousId,
            'Bajaste de peso.',
            'Sigue así.',
            new WeightDelta(-1.2),
            new CompositionDelta(-0.4),
            new CompositionDelta(0.3),
            null,
            ProgressAnalysisStatus::Ready,
            $failed->id,
        );

        $saved = $repository->save($ready);
        $found = $repository->findById($failed->id);

        $this->assertSame($failed->id->value, $saved->id?->value);
        $this->assertNotNull($found);
        $this->assertSame(ProgressAnalysisStatus::Ready, $found->status);
        $this->assertSame('Bajaste de peso.', $found->summary);
        $this->assertDatabaseCount('progress_analyses', 1);
    }

    public function test_it_persists_a_failed_analysis_without_texts(): void
    {
        $user = User::factory()->create();
        $userId = new UserId((int) $user->id);
        $previousId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-01 08:00:00'));
        $currentId = $this->snapshotId($userId, new DateTimeImmutable('2026-12-08 08:00:00'));

        $saved = $this->repository()->save($this->failedFollowUp($userId, $currentId, $previousId));
        $found = $this->repository()->findByBodySnapshotId($currentId);

        $this->assertNotNull($saved->id);
        $this->assertNotNull($found);
        $this->assertSame(ProgressAnalysisStatus::Failed, $found->status);
        $this->assertNull($found->summary);
        $this->assertNull($found->recommendation);
        $this->assertSame(-1.2, $found->weightDelta?->kilograms);
        $this->assertDatabaseHas('progress_analyses', [
            'id' => $saved->id->value,
            'status' => 'failed',
            'summary' => null,
            'recommendation' => null,
        ]);
    }

    private function repository(): EloquentProgressAnalysisRepository
    {
        return new EloquentProgressAnalysisRepository;
    }

    private function snapshotId(
        UserId $userId,
        DateTimeImmutable $recordedAt = new DateTimeImmutable('2026-12-08 08:00:00'),
    ): BodySnapshotId {
        $saved = (new EloquentBodySnapshotRepository)->save(BodySnapshot::create(
            $userId,
            new Weight(80.0),
            BodyMassIndex::of(24.7),
            $recordedAt,
        ));

        $this->assertNotNull($saved->id);

        return $saved->id;
    }

    private function readyFirst(UserId $userId, BodySnapshotId $snapshotId): ProgressAnalysis
    {
        return new ProgressAnalysis(
            $userId,
            $snapshotId,
            null,
            'Peso estable.',
            'Mantén el plan.',
            null,
            null,
            null,
            null,
            ProgressAnalysisStatus::Ready,
        );
    }

    private function readyFollowUp(
        UserId $userId,
        BodySnapshotId $snapshotId,
        BodySnapshotId $previousId,
    ): ProgressAnalysis {
        return new ProgressAnalysis(
            $userId,
            $snapshotId,
            $previousId,
            'Bajaste de peso.',
            'Sigue así.',
            new WeightDelta(-1.2),
            new CompositionDelta(-0.4),
            new CompositionDelta(0.3),
            null,
            ProgressAnalysisStatus::Ready,
        );
    }

    private function failedFollowUp(
        UserId $userId,
        BodySnapshotId $snapshotId,
        BodySnapshotId $previousId,
    ): ProgressAnalysis {
        return new ProgressAnalysis(
            $userId,
            $snapshotId,
            $previousId,
            null,
            null,
            new WeightDelta(-1.2),
            new CompositionDelta(-0.4),
            new CompositionDelta(0.3),
            null,
            ProgressAnalysisStatus::Failed,
        );
    }
}
