<?php

declare(strict_types=1);

namespace App\Application\Progress;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Contracts\ProgressAnalysisQueue;

final readonly class QueueProgressAnalysis
{
    public function __construct(
        private ProgressAnalysisQueue $queue,
    ) {}

    public function handle(BodySnapshotId $snapshotId): void
    {
        $this->queue->enqueue($snapshotId);
    }
}
