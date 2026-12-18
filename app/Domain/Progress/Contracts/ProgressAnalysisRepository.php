<?php

declare(strict_types=1);

namespace App\Domain\Progress\Contracts;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Progress\ValueObjects\ProgressAnalysisId;

interface ProgressAnalysisRepository
{
    public function save(ProgressAnalysis $analysis): ProgressAnalysis;

    public function findById(ProgressAnalysisId $id): ?ProgressAnalysis;

    public function findByBodySnapshotId(BodySnapshotId $snapshotId): ?ProgressAnalysis;
}
