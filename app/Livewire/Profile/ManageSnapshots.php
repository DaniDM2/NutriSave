<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Application\Profile\BodySnapshotView;
use App\Application\Profile\ListBodySnapshots;
use App\Application\Profile\RecordBodySnapshot;
use App\Application\Profile\ShowSnapshotStatus;
use App\Application\Progress\ListProgressAnalyses;
use App\Application\Progress\ProgressAnalysisView;
use App\Application\Progress\QueueProgressAnalysis;
use App\Application\Progress\ShowProgressAnalysis;
use App\Domain\Profile\Exceptions\InvalidCompositionPercent;
use App\Domain\Profile\Exceptions\InvalidWeight;
use App\Domain\Profile\Exceptions\ProfileNotFound;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ManageSnapshots extends Component
{
    public ?float $weightKg = null;

    public ?float $bodyFat = null;

    public ?float $muscle = null;

    public ?float $water = null;

    public string $status = '';

    public bool $hasProfile = false;

    public bool $isStale = false;

    public ?int $cadenceDays = null;

    public ?int $daysSinceRecorded = null;

    /**
     * @var list<array{id: int, weightKg: float, bmi: float, bodyFat: ?float, muscle: ?float, water: ?float, recordedAt: string, analysis: ?array{status: string, summary: ?string, recommendation: ?string, deltas: ?string}}>
     */
    public array $snapshots = [];

    public bool $showAnalysisPopup = false;

    public bool $analysisPending = false;

    public ?int $analyzingSnapshotId = null;

    public ?string $analysisStatus = null;

    public ?string $analysisSummary = null;

    public ?string $analysisRecommendation = null;

    public ?string $analysisDeltas = null;

    public function mount(ShowSnapshotStatus $status, ListBodySnapshots $list, ListProgressAnalyses $analyses): void
    {
        $this->hydrateFrom($status, $list, $analyses);
    }

    #[On('snapshot-recorded')]
    #[On('profile-saved')]
    public function refresh(ShowSnapshotStatus $status, ListBodySnapshots $list, ListProgressAnalyses $analyses): void
    {
        $this->hydrateFrom($status, $list, $analyses);
    }

    #[On('scale-reading-accepted')]
    public function fillFromScaleReading(?float $weightKg, ?float $bodyFat, ?float $muscle, ?float $water): void
    {
        $this->weightKg = $weightKg;
        $this->bodyFat = $bodyFat;
        $this->muscle = $muscle;
        $this->water = $water;
    }

    public function save(
        RecordBodySnapshot $record,
        QueueProgressAnalysis $queue,
        ShowSnapshotStatus $status,
        ListBodySnapshots $list,
        ListProgressAnalyses $analyses,
        ShowProgressAnalysis $showAnalysis,
    ): void {
        $this->validate([
            'weightKg' => ['required', 'numeric', 'min:20', 'max:400'],
            'bodyFat' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'muscle' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'water' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $snapshot = $record->handle(
                $this->userId(),
                (float) $this->weightKg,
                $this->bodyFat,
                $this->muscle,
                $this->water,
            );

            if ($snapshot->id !== null) {
                try {
                    $queue->handle($snapshot->id);
                } catch (DomainException) {
                    // Sync queue rethrows; Redis workers still fail in Horizon.
                }

                $this->analyzingSnapshotId = $snapshot->id->value;
                $this->showAnalysisPopup = true;
                $this->analysisPending = true;
                $this->clearAnalysisText();
            }

            $this->status = 'Peso registrado.';
            $this->weightKg = null;
            $this->bodyFat = null;
            $this->muscle = null;
            $this->water = null;
            $this->hydrateFrom($status, $list, $analyses);
            $this->pullAnalysis($showAnalysis, $status, $list, $analyses);
        } catch (ProfileNotFound) {
            $this->status = 'Completa tu perfil para registrar el peso.';
            $this->hydrateFrom($status, $list, $analyses);
        } catch (InvalidWeight) {
            $this->addError('weightKg', 'El peso no es válido.');
        } catch (InvalidCompositionPercent) {
            $this->addError('bodyFat', 'El porcentaje no es válido.');
        }
    }

    public function pullAnalysis(
        ShowProgressAnalysis $showAnalysis,
        ShowSnapshotStatus $status,
        ListBodySnapshots $list,
        ListProgressAnalyses $analyses,
    ): void {
        if (! $this->analysisPending || $this->analyzingSnapshotId === null) {
            return;
        }

        $view = $showAnalysis->handle($this->userId(), new BodySnapshotId($this->analyzingSnapshotId));

        if ($view === null) {
            return;
        }

        $this->applyPopup($view);
        $this->analysisPending = false;
        $this->hydrateFrom($status, $list, $analyses);
    }

    public function dismissAnalysis(): void
    {
        $this->showAnalysisPopup = false;
    }

    private function hydrateFrom(
        ShowSnapshotStatus $status,
        ListBodySnapshots $list,
        ListProgressAnalyses $analyses,
    ): void {
        $userId = $this->userId();
        $view = $status->handle($userId);
        $this->hasProfile = $view->hasProfile;
        $this->isStale = $view->isStale;
        $this->cadenceDays = $view->cadenceDays;
        $this->daysSinceRecorded = $view->daysSinceRecorded;

        $bySnapshot = [];

        foreach ($analyses->handle($userId) as $analysis) {
            $bySnapshot[$analysis->bodySnapshotId->value] = $this->analysisRow($analysis);
        }

        $this->snapshots = array_map(
            fn (BodySnapshotView $snapshot): array => [
                'id' => $snapshot->id->value,
                'weightKg' => $snapshot->weightKg,
                'bmi' => $snapshot->bmi,
                'bodyFat' => $snapshot->bodyFat,
                'muscle' => $snapshot->muscle,
                'water' => $snapshot->water,
                'recordedAt' => $snapshot->recordedAt->format('d/m/Y H:i'),
                'analysis' => $bySnapshot[$snapshot->id->value] ?? null,
            ],
            $list->handle($userId),
        );
    }

    private function applyPopup(ProgressAnalysisView $view): void
    {
        $this->analysisStatus = $view->status->value;
        $this->analysisSummary = $view->summary;
        $this->analysisRecommendation = $view->recommendation;
        $this->analysisDeltas = $this->formatDeltas($view);
    }

    /**
     * @return array{status: string, summary: ?string, recommendation: ?string, deltas: ?string}
     */
    private function analysisRow(ProgressAnalysisView $view): array
    {
        return [
            'status' => $view->status->value,
            'summary' => $view->summary,
            'recommendation' => $view->recommendation,
            'deltas' => $this->formatDeltas($view),
        ];
    }

    private function formatDeltas(ProgressAnalysisView $view): ?string
    {
        $parts = [];

        if ($view->weightDeltaKg !== null) {
            $parts[] = 'Peso '.$this->signed($view->weightDeltaKg).' kg';
        }

        if ($view->bodyFatDelta !== null) {
            $parts[] = 'Grasa '.$this->signed($view->bodyFatDelta).'%';
        }

        if ($view->muscleDelta !== null) {
            $parts[] = 'Músculo '.$this->signed($view->muscleDelta).'%';
        }

        if ($view->waterDelta !== null) {
            $parts[] = 'Agua '.$this->signed($view->waterDelta).'%';
        }

        if ($parts === []) {
            return null;
        }

        return implode(' · ', $parts);
    }

    private function signed(float $value): string
    {
        $formatted = rtrim(rtrim(sprintf('%.2f', $value), '0'), '.');

        if ($value > 0) {
            return '+'.$formatted;
        }

        return $formatted;
    }

    private function clearAnalysisText(): void
    {
        $this->analysisStatus = null;
        $this->analysisSummary = null;
        $this->analysisRecommendation = null;
        $this->analysisDeltas = null;
    }

    private function userId(): UserId
    {
        return new UserId((int) Auth::id());
    }
}
