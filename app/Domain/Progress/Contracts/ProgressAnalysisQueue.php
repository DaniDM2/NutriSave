<?php

declare(strict_types=1);

namespace App\Domain\Progress\Contracts;

use App\Domain\Profile\ValueObjects\BodySnapshotId;

interface ProgressAnalysisQueue
{
    public function enqueue(BodySnapshotId $snapshotId): void;
}
