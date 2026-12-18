<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Application\Profile\CreateProfile;
use App\Application\Progress\AnalyzeProgress;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Profile\ValueObjects\BodyMassIndex;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\AnalyzeProgressJob;
use DateTimeImmutable;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryProfileRepository;
use Tests\Fakes\InMemoryProgressAnalysisRepository;

class AnalyzeProgressJobTest extends TestCase
{
    public function test_it_saves_a_ready_analysis_from_the_queued_snapshot(): void
    {
        [$analyze, $analyses, $snapshotId, $agent] = $this->readySnapshot();

        (new AnalyzeProgressJob($snapshotId))->handle($analyze);

        $saved = $analyses->findByBodySnapshotId(new BodySnapshotId($snapshotId));
        $this->assertNotNull($saved);
        $this->assertSame(ProgressAnalysisStatus::Ready, $saved->status);
        $this->assertSame(1, $agent->composeProgressAnalysisCalls);
        $this->assertSame(3, (new AnalyzeProgressJob($snapshotId))->tries);
        $this->assertSame([15, 30], (new AnalyzeProgressJob($snapshotId))->backoff);
    }

    public function test_it_leaves_no_row_when_gemini_fails_once(): void
    {
        [$analyze, $analyses, $snapshotId, $agent] = $this->readySnapshot();
        $agent->failProgressTimes = 1;
        $job = new AnalyzeProgressJob($snapshotId);

        try {
            $job->handle($analyze);
            $this->fail('The first Gemini failure should be retried.');
        } catch (AiStructuredOutputFailed) {
            $this->assertNull($analyses->findByBodySnapshotId(new BodySnapshotId($snapshotId)));
            $this->assertSame(1, $agent->composeProgressAnalysisCalls);
        }

        $job->handle($analyze);

        $saved = $analyses->findByBodySnapshotId(new BodySnapshotId($snapshotId));
        $this->assertNotNull($saved);
        $this->assertSame(ProgressAnalysisStatus::Ready, $saved->status);
        $this->assertSame(2, $agent->composeProgressAnalysisCalls);
    }

    public function test_it_marks_the_analysis_failed_when_the_provider_is_not_configured(): void
    {
        [$analyze, $analyses, $snapshotId] = $this->readySnapshot(configured: false);

        try {
            (new AnalyzeProgressJob($snapshotId))->handle($analyze);
            $this->fail('Expected AiProviderNotConfigured.');
        } catch (AiProviderNotConfigured) {
            $saved = $analyses->findByBodySnapshotId(new BodySnapshotId($snapshotId));
            $this->assertNotNull($saved);
            $this->assertSame(ProgressAnalysisStatus::Failed, $saved->status);
        }
    }

    public function test_it_marks_the_analysis_failed_when_gemini_attempts_are_exhausted(): void
    {
        [$analyze, $analyses, $snapshotId] = $this->readySnapshot();
        $job = new AnalyzeProgressJob($snapshotId);

        $this->failJob($job, $analyze);

        $saved = $analyses->findByBodySnapshotId(new BodySnapshotId($snapshotId));
        $this->assertNotNull($saved);
        $this->assertSame(ProgressAnalysisStatus::Failed, $saved->status);
    }

    /**
     * @return array{AnalyzeProgress, InMemoryProgressAnalysisRepository, int, FakeAiAgent}
     */
    private function readySnapshot(bool $configured = true): array
    {
        $profiles = new InMemoryProfileRepository;
        $snapshots = new InMemoryBodySnapshotRepository;
        $analyses = new InMemoryProgressAnalysisRepository;
        $agent = new FakeAiAgent(configured: $configured);
        $userId = new UserId(1);
        (new CreateProfile($profiles))->handle(
            $userId,
            'male',
            '1996-11-21',
            180,
            'moderate',
            [],
            'maintain',
            14,
        );
        $weight = new Weight(80.0);
        $snapshot = $snapshots->save(BodySnapshot::create(
            $userId,
            $weight,
            BodyMassIndex::from(new Height(180), $weight),
            new DateTimeImmutable('2026-12-18 10:00:00'),
        ));
        $this->assertNotNull($snapshot->id);

        return [
            new AnalyzeProgress($snapshots, $profiles, $analyses, $agent),
            $analyses,
            $snapshot->id->value,
            $agent,
        ];
    }

    private function failJob(AnalyzeProgressJob $job, AnalyzeProgress $analyze): void
    {
        $container = new Container;
        $container->instance(AnalyzeProgress::class, $analyze);
        $previous = Container::getInstance();
        Container::setInstance($container);

        try {
            $job->failed(new AiStructuredOutputFailed);
        } finally {
            Container::setInstance($previous);
        }
    }
}
