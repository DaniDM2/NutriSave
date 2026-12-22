<?php

declare(strict_types=1);

namespace App\Application\Progress;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\Contracts\ProfileRepository;
use App\Domain\Profile\Exceptions\BodySnapshotNotFound;
use App\Domain\Profile\Exceptions\ProfileNotFound;
use App\Domain\Profile\ValueObjects\BodySnapshot;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\Profile;
use App\Domain\Profile\ValueObjects\SportName;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Progress\Exceptions\ProgressAnalysisAlreadyExists;
use App\Domain\Progress\ProgressAnalysisStatus;
use App\Domain\Progress\ProgressChange;
use App\Domain\Progress\ValueObjects\ProgressAnalysis;
use DateTimeImmutable;

final readonly class AnalyzeProgress
{
    public function __construct(
        private BodySnapshotRepository $snapshots,
        private ProfileRepository $profiles,
        private ProgressAnalysisRepository $analyses,
        private AiAgent $agent,
    ) {}

    public function handle(BodySnapshotId $snapshotId, ?DateTimeImmutable $now = null): ProgressAnalysis
    {
        $now ??= new DateTimeImmutable;
        $snapshot = $this->snapshots->findById($snapshotId);

        if ($snapshot === null || $snapshot->id === null) {
            throw new BodySnapshotNotFound;
        }

        $existing = $this->analyses->findByBodySnapshotId($snapshot->id);

        if ($existing !== null) {
            return $existing;
        }

        $profile = $this->profiles->findByUserId($snapshot->userId);

        if ($profile === null || $profile->id === null) {
            throw new ProfileNotFound;
        }

        $previous = $this->previousSnapshot($snapshot);
        $change = ProgressChange::between($snapshot, $previous);
        $narrative = $this->agent->composeProgressAnalysis(
            $this->prompt($profile, $snapshot, $previous, $change, $now),
        );

        try {
            return $this->analyses->save(new ProgressAnalysis(
                $snapshot->userId,
                $snapshot->id,
                $change->previousBodySnapshotId,
                $narrative->summary,
                $narrative->recommendation,
                $change->weightDelta,
                $change->bodyFatDelta,
                $change->muscleDelta,
                $change->waterDelta,
                ProgressAnalysisStatus::Ready,
            ));
        } catch (ProgressAnalysisAlreadyExists) {
            $saved = $this->analyses->findByBodySnapshotId($snapshot->id);

            if ($saved === null) {
                throw new ProgressAnalysisAlreadyExists;
            }

            return $saved;
        }
    }

    public function markFailed(BodySnapshotId $snapshotId): void
    {
        $snapshot = $this->snapshots->findById($snapshotId);

        if ($snapshot === null || $snapshot->id === null) {
            return;
        }

        if ($this->analyses->findByBodySnapshotId($snapshot->id) !== null) {
            return;
        }

        $previous = $this->previousSnapshot($snapshot);
        $change = ProgressChange::between($snapshot, $previous);

        try {
            $this->analyses->save(new ProgressAnalysis(
                $snapshot->userId,
                $snapshot->id,
                $change->previousBodySnapshotId,
                null,
                null,
                $change->weightDelta,
                $change->bodyFatDelta,
                $change->muscleDelta,
                $change->waterDelta,
                ProgressAnalysisStatus::Failed,
            ));
        } catch (ProgressAnalysisAlreadyExists) {
        }
    }

    private function previousSnapshot(BodySnapshot $snapshot): ?BodySnapshot
    {
        $history = $this->snapshots->listByUserId($snapshot->userId);
        $seenCurrent = false;

        foreach ($history as $candidate) {
            if ($candidate->id?->value === $snapshot->id?->value) {
                $seenCurrent = true;

                continue;
            }

            if ($seenCurrent) {
                return $candidate;
            }
        }

        return null;
    }

    private function prompt(
        Profile $profile,
        BodySnapshot $snapshot,
        ?BodySnapshot $previous,
        ProgressChange $change,
        DateTimeImmutable $now,
    ): string {
        $sports = array_map(
            fn (SportName $sport): string => $sport->value,
            $profile->sports,
        );
        $lines = [
            'Sexo: '.$profile->sex->value,
            'Edad: '.$profile->ageOn($now),
            'AlturaCm: '.$profile->height->centimeters,
            'Actividad: '.$profile->activityLevel->value,
            'Deportes: '.($sports === [] ? 'ninguno' : implode(', ', $sports)),
            'Objetivo: '.$profile->goal->value,
            'PesoActual: '.$snapshot->weight->kilograms,
            'ImcActual: '.$snapshot->bmi->value,
            'GrasaActual: '.$this->percent($snapshot->bodyFat?->value),
            'MusculoActual: '.$this->percent($snapshot->muscle?->value),
            'AguaActual: '.$this->percent($snapshot->water?->value),
            'FechaActual: '.$snapshot->recordedAt->format('Y-m-d H:i'),
        ];

        if ($previous === null) {
            $lines[] = 'PesajeAnterior: ninguno';

            return implode("\n", $lines);
        }

        $lines[] = 'PesoAnterior: '.$previous->weight->kilograms;
        $lines[] = 'ImcAnterior: '.$previous->bmi->value;
        $lines[] = 'GrasaAnterior: '.$this->percent($previous->bodyFat?->value);
        $lines[] = 'MusculoAnterior: '.$this->percent($previous->muscle?->value);
        $lines[] = 'AguaAnterior: '.$this->percent($previous->water?->value);
        $lines[] = 'FechaAnterior: '.$previous->recordedAt->format('Y-m-d H:i');
        $lines[] = 'deltaPeso: '.$change->weightDelta?->kilograms;
        $lines[] = 'deltaGrasa: '.$this->percent($change->bodyFatDelta?->value);
        $lines[] = 'deltaMusculo: '.$this->percent($change->muscleDelta?->value);
        $lines[] = 'deltaAgua: '.$this->percent($change->waterDelta?->value);
        $lines[] = 'Las kcal y los deltas ya están calculados; no los recalcules.';

        return implode("\n", $lines);
    }

    private function percent(?float $value): string
    {
        return $value === null ? 'null' : (string) $value;
    }
}
