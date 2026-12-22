<?php

declare(strict_types=1);

namespace App\Application\Progress;

use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ShowProgressAnalysis
{
    public function __construct(
        private BodySnapshotRepository $snapshots,
        private ProgressAnalysisRepository $analyses,
    ) {}

    public function handle(UserId $actorId, BodySnapshotId $snapshotId): ?ProgressAnalysisView
    {
        $snapshot = $this->snapshots->findById($snapshotId);

        if ($snapshot === null || $snapshot->userId->value !== $actorId->value) {
            return null;
        }

        $analysis = $this->analyses->findByBodySnapshotId($snapshotId);

        if ($analysis === null) {
            return null;
        }

        return ProgressAnalysisView::fromAnalysis($analysis);
    }
}
