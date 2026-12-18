<?php

declare(strict_types=1);

namespace App\Application\Progress;

use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ListProgressAnalyses
{
    public function __construct(
        private BodySnapshotRepository $snapshots,
        private ProgressAnalysisRepository $analyses,
    ) {}

    /**
     * @return list<ProgressAnalysisView>
     */
    public function handle(UserId $actorId): array
    {
        $views = [];

        foreach ($this->snapshots->listByUserId($actorId) as $snapshot) {
            if ($snapshot->id === null) {
                continue;
            }

            $analysis = $this->analyses->findByBodySnapshotId($snapshot->id);

            if ($analysis === null) {
                continue;
            }

            $views[] = ProgressAnalysisView::fromAnalysis($analysis);
        }

        return $views;
    }
}
