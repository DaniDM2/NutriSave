<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Progress\Exceptions\ProgressAnalysisAlreadyExists;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ValueObjects\CompositionDelta;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use App\Domain\Progress\ValueObjects\ProgressAnalysisId;
use App\Domain\Progress\ValueObjects\WeightDelta;
use App\Domain\Shared\ValueObjects\UserId;
use App\Models\ProgressAnalysis as ProgressAnalysisModel;
use Illuminate\Database\UniqueConstraintViolationException;

final class EloquentProgressAnalysisRepository implements ProgressAnalysisRepository
{
    public function save(ProgressAnalysis $analysis): ProgressAnalysis
    {
        try {
            if ($analysis->id === null) {
                $model = ProgressAnalysisModel::query()->create($this->attributes($analysis));

                return $analysis->withId(new ProgressAnalysisId((int) $model->id));
            }

            $model = ProgressAnalysisModel::query()->findOrFail($analysis->id->value);
            $model->update($this->attributes($analysis));

            return $analysis;
        } catch (UniqueConstraintViolationException) {
            throw new ProgressAnalysisAlreadyExists;
        }
    }

    public function findById(ProgressAnalysisId $id): ?ProgressAnalysis
    {
        $model = ProgressAnalysisModel::query()->find($id->value);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByBodySnapshotId(BodySnapshotId $snapshotId): ?ProgressAnalysis
    {
        $model = ProgressAnalysisModel::query()
            ->where('body_snapshot_id', $snapshotId->value)
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ProgressAnalysis $analysis): array
    {
        return [
            'user_id' => $analysis->userId->value,
            'body_snapshot_id' => $analysis->bodySnapshotId->value,
            'previous_body_snapshot_id' => $analysis->previousBodySnapshotId?->value,
            'summary' => $analysis->summary,
            'recommendation' => $analysis->recommendation,
            'weight_delta_kg' => $analysis->weightDelta?->kilograms,
            'body_fat_delta' => $analysis->bodyFatDelta?->value,
            'muscle_delta' => $analysis->muscleDelta?->value,
            'water_delta' => $analysis->waterDelta?->value,
            'status' => $analysis->status->value,
        ];
    }

    private function toDomain(ProgressAnalysisModel $model): ProgressAnalysis
    {
        return new ProgressAnalysis(
            new UserId((int) $model->user_id),
            new BodySnapshotId((int) $model->body_snapshot_id),
            $model->previous_body_snapshot_id === null
                ? null
                : new BodySnapshotId((int) $model->previous_body_snapshot_id),
            $model->summary === null ? null : (string) $model->summary,
            $model->recommendation === null ? null : (string) $model->recommendation,
            $this->weightDelta($model->weight_delta_kg),
            $this->compositionDelta($model->body_fat_delta),
            $this->compositionDelta($model->muscle_delta),
            $this->compositionDelta($model->water_delta),
            ProgressAnalysisStatus::from((string) $model->status),
            new ProgressAnalysisId((int) $model->id),
        );
    }

    private function weightDelta(mixed $value): ?WeightDelta
    {
        if ($value === null) {
            return null;
        }

        return new WeightDelta((float) $value);
    }

    private function compositionDelta(mixed $value): ?CompositionDelta
    {
        if ($value === null) {
            return null;
        }

        return new CompositionDelta((float) $value);
    }
}
