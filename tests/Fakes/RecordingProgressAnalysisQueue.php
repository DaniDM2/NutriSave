<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Contracts\ProgressAnalysisQueue;

final class RecordingProgressAnalysisQueue implements ProgressAnalysisQueue
{
    /** @var list<BodySnapshotId> */
    public array $enqueued = [];

    public function enqueue(BodySnapshotId $snapshotId): void
    {
        $this->enqueued[] = $snapshotId;
    }
}
