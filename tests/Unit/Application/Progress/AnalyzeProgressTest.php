<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Progress;

use App\Application\Profile\CreateProfile;
use App\Application\Progress\AnalyzeProgress;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Profile\Exceptions\BodySnapshotNotFound;
use App\Domain\Profile\Exceptions\ProfileNotFound;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\CompositionPercent;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryProfileRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;

class AnalyzeProgressTest extends TestCase
{
    private DateTimeImmutable $now;

    private InMemoryProfileRepository $profiles;

    private InMemoryBodySnapshotRepository $snapshots;

    private InMemoryProgressAnalysisRepository $analyses;

    private FakeAiAgent $agent;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-12-18 10:00:00');
        $this->profiles = new InMemoryProfileRepository;
        $this->snapshots = new InMemoryBodySnapshotRepository;
        $this->analyses = new InMemoryProgressAnalysisRepository;
        $this->agent = new FakeAiAgent;
    }

    public function test_it_saves_a_ready_first_analysis_without_deltas(): void
    {
        $userId = new UserId(1);
        $this->createProfile($userId);
        $snapshot = $this->seedSnapshot($userId, 80.0, $this->now);

        $analysis = $this->useCase()->handle($snapshot->id, $this->now);

        $this->assertNotNull($analysis->id);
        $this->assertSame(ProgressAnalysisStatus::Ready, $analysis->status);
        $this->assertNull($analysis->previousBodySnapshotId);
        $this->assertNull($analysis->weightDelta);
        $this->assertSame('Peso estable.', $analysis->summary);
        $this->assertSame('Mantén el plan.', $analysis->recommendation);
        $this->assertSame(1, $this->agent->composeProgressAnalysisCalls);
        $this->assertNotNull($this->agent->lastProgressPrompt);
        $this->assertStringContainsString('maintain', $this->agent->lastProgressPrompt);
        $this->assertStringContainsString('80', $this->agent->lastProgressPrompt);
        $this->assertStringContainsString('male', $this->agent->lastProgressPrompt);
        $this->assertStringNotContainsString('deltaPeso', $this->agent->lastProgressPrompt);
    }

    public function test_it_computes_deltas_in_php_and_sends_them_to_the_agent(): void
    {
        $userId = new UserId(1);
        $this->createProfile($userId);
        $previous = $this->seedSnapshot(
            $userId,
            81.2,
            new DateTimeImmutable('2026-12-11 10:00:00'),
            18.9,
            41.7,
            54.6,
        );
        $current = $this->seedSnapshot($userId, 80.0, $this->now, 18.5, 42.0, 55.1);

        $analysis = $this->useCase()->handle($current->id, $this->now);

        $this->assertSame($previous->id?->value, $analysis->previousBodySnapshotId?->value);
        $this->assertSame(-1.2, $analysis->weightDelta?->kilograms);
        $this->assertSame(-0.4, $analysis->bodyFatDelta?->value);
        $this->assertSame(0.3, $analysis->muscleDelta?->value);
        $this->assertSame(0.5, $analysis->waterDelta?->value);
        $this->assertStringContainsString('-1.2', $this->agent->lastProgressPrompt ?? '');
        $this->assertStringContainsString('81.2', $this->agent->lastProgressPrompt ?? '');
        $this->assertStringContainsString('kcal', mb_strtolower($this->agent->lastProgressPrompt ?? ''));
    }

    public function test_it_does_not_call_the_agent_again_when_the_snapshot_already_has_an_analysis(): void
    {
        $userId = new UserId(1);
        $this->createProfile($userId);
        $snapshot = $this->seedSnapshot($userId, 80.0, $this->now);
        $first = $this->useCase()->handle($snapshot->id, $this->now);
        $again = $this->useCase()->handle($snapshot->id, $this->now);

        $this->assertSame($first->id?->value, $again->id?->value);
        $this->assertSame(1, $this->agent->composeProgressAnalysisCalls);
        $this->assertSame(1, $this->analyses->count());
    }

    public function test_it_keeps_no_row_when_gemini_does_not_answer(): void
    {
        $userId = new UserId(1);
        $this->createProfile($userId);
        $snapshot = $this->seedSnapshot($userId, 80.0, $this->now);
        $this->agent->failProgressTimes = 1;

        $this->expectException(AiStructuredOutputFailed::class);

        try {
            $this->useCase()->handle($snapshot->id, $this->now);
        } finally {
            $this->assertNull($this->analyses->findByBodySnapshotId($snapshot->id));
        }
    }

    public function test_it_rejects_an_unknown_snapshot(): void
    {
        $this->expectException(BodySnapshotNotFound::class);

        $this->useCase()->handle(new BodySnapshotId(99), $this->now);
    }

    public function test_it_rejects_a_snapshot_without_a_profile(): void
    {
        $snapshot = $this->seedSnapshot(new UserId(1), 80.0, $this->now);

        $this->expectException(ProfileNotFound::class);

        $this->useCase()->handle($snapshot->id, $this->now);
    }

    private function useCase(): AnalyzeProgress
    {
        return new AnalyzeProgress(
            $this->snapshots,
            $this->profiles,
            $this->analyses,
            $this->agent,
        );
    }

    private function createProfile(UserId $userId): void
    {
        (new CreateProfile($this->profiles))->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            ['running'],
            'maintain',
            14,
        );
    }

    private function seedSnapshot(
        UserId $userId,
        float $weightKg,
        DateTimeImmutable $recordedAt,
        ?float $bodyFat = null,
        ?float $muscle = null,
        ?float $water = null,
    ): BodySnapshot {
        $weight = new Weight($weightKg);

        return $this->snapshots->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            $recordedAt,
            $bodyFat === null ? null : new CompositionPercent($bodyFat),
            $muscle === null ? null : new CompositionPercent($muscle),
            $water === null ? null : new CompositionPercent($water),
        ));
    }
}
