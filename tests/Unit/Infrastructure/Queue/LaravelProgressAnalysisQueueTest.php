<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Infrastructure\Queue\AnalyzeProgressJob;
use App\Infrastructure\Queue\LaravelProgressAnalysisQueue;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class LaravelProgressAnalysisQueueTest extends TestCase
{
    public function test_it_dispatches_analyze_progress_job(): void
    {
        Bus::fake();

        (new LaravelProgressAnalysisQueue)->enqueue(new BodySnapshotId(3));

        Bus::assertDispatched(AnalyzeProgressJob::class, function (AnalyzeProgressJob $job): bool {
            return $job->bodySnapshotId === 3;
        });
    }
}
