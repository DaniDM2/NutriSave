<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Application\Diet\ShowLatestDietPlan;
use App\Application\Diet\ShowPendingDietPlan;
use App\Application\Household\ShowHousehold;
use App\Application\Profile\BodySnapshotView;
use App\Application\Profile\ListBodySnapshots;
use App\Application\Profile\ShowSnapshotStatus;
use App\Application\Progress\ListProgressAnalyses;
use App\Application\Progress\ProgressAnalysisView;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Inicio')]
class Dashboard extends Component
{
    public bool $hasHousehold = false;

    public bool $hasProfile = false;

    public bool $hasSnapshot = false;

    public bool $isStale = false;

    public ?int $cadenceDays = null;

    public ?int $daysSinceRecorded = null;

    /**
     * @var list<array{id: int, weightKg: float, bmi: float, bodyFat: ?float, muscle: ?float, water: ?float, recordedAt: string, analysis: ?array{status: string, summary: ?string, recommendation: ?string, deltas: ?string}}>
     */
    public array $snapshots = [];

    public bool $generating = false;

    public function mount(
        ShowHousehold $household,
        ShowSnapshotStatus $status,
        ListBodySnapshots $list,
        ListProgressAnalyses $analyses,
        ShowPendingDietPlan $pending,
    ): void {
        $userId = new UserId((int) Auth::id());
        $this->hasHousehold = $household->handle($userId) !== null;
        $this->refreshPending($pending);

        $view = $status->handle($userId);
        $this->hasProfile = $view->hasProfile;
        $this->hasSnapshot = $view->hasSnapshot;
        $this->isStale = $view->isStale;
        $this->cadenceDays = $view->cadenceDays;
        $this->daysSinceRecorded = $view->daysSinceRecorded;

        if (! $this->hasProfile) {
            return;
        }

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

    public function refreshPending(ShowPendingDietPlan $pending): void
    {
        $this->generating = $pending->handle(new UserId((int) Auth::id())) !== null;
    }

    public function render(ShowLatestDietPlan $latest): View
    {
        return view('livewire.dashboard', [
            'latestPlan' => $latest->handle(new UserId((int) Auth::id())),
        ]);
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
}
