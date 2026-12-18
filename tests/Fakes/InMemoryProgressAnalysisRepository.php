<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Progress\Exceptions\ProgressAnalysisAlreadyExists;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Progress\ValueObjects\ProgressAnalysisId;

final class InMemoryProgressAnalysisRepository implements ProgressAnalysisRepository
{
    /** @var array<int, ProgressAnalysis> */
    private array $analyses = [];

    private int $nextId = 1;

    public function save(ProgressAnalysis $analysis): ProgressAnalysis
    {
        if ($analysis->id === null) {
            foreach ($this->analyses as $existing) {
                if ($existing->bodySnapshotId->value === $analysis->bodySnapshotId->value) {
                    throw new ProgressAnalysisAlreadyExists;
                }
            }

            $analysis = $analysis->withId(new ProgressAnalysisId($this->nextId));
            $this->nextId++;
        }

        $this->analyses[$analysis->id->value] = $analysis;

        return $analysis;
    }

    public function findById(ProgressAnalysisId $id): ?ProgressAnalysis
    {
        return $this->analyses[$id->value] ?? null;
    }

    public function findByBodySnapshotId(BodySnapshotId $snapshotId): ?ProgressAnalysis
    {
        foreach ($this->analyses as $analysis) {
            if ($analysis->bodySnapshotId->value === $snapshotId->value) {
                return $analysis;
            }
        }

        return null;
    }

    public function count(): int
    {
        return count($this->analyses);
    }
}
