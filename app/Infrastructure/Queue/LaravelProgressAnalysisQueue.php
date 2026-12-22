<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Contracts\ProgressAnalysisQueue;

final class LaravelProgressAnalysisQueue implements ProgressAnalysisQueue
{
    public function enqueue(BodySnapshotId $snapshotId): void
    {
        AnalyzeProgressJob::dispatch($snapshotId->value);
    }
}
