<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Progress;

use App\Application\Progress\QueueProgressAnalysis;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\RecordingProgressAnalysisQueue;

class QueueProgressAnalysisTest extends TestCase
{
    public function test_it_enqueues_analysis_for_the_snapshot(): void
    {
        $queue = new RecordingProgressAnalysisQueue;
        $snapshotId = new BodySnapshotId(3);

        (new QueueProgressAnalysis($queue))->handle($snapshotId);

        $this->assertSame([$snapshotId], $queue->enqueued);
    }
}
