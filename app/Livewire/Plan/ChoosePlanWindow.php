<?php

declare(strict_types=1);

namespace App\Livewire\Plan;

use App\Application\Diet\QueueDietPlanGeneration;
use App\Application\Diet\RequestDietPlan;
use App\Application\Diet\ShowActiveDietPlan;
use App\Application\Diet\ShowDietPlanProgress;
use App\Application\Diet\ShowPendingDietPlan;
use App\Application\Plan\MemberSnapshotReadiness;
use App\Application\Plan\PlanWindowMemberView;
use App\Application\Plan\ShowPlanWindowReadiness;
use App\Domain\Diet\Exceptions\DietPlanNotFound;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Progress\Exceptions\ProgressAnalysisPending;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ventana del plan')]
class ChoosePlanWindow extends Component
{
    /**
     * @var array<string, string>
     */
    private const DURATIONS = [
        'weekly' => 'Semanal (7 días)',
        'biweekly' => 'Bisemanal (14 días)',
        'custom' => 'Personalizada',
    ];

    /**
     * @var array<string, string>
     */
    private const WEEKDAYS = [
        'mon' => 'Lunes',
        'tue' => 'Martes',
        'wed' => 'Miércoles',
        'thu' => 'Jueves',
        'fri' => 'Viernes',
        'sat' => 'Sábado',
        'sun' => 'Domingo',
    ];

    public string $duration = '';

    public ?int $customDays = null;

    /** @var list<string> */
    public array $days = [];

    public bool $hasHousehold = false;

    public ?string $activePlanGeneratedOn = null;

    public bool $reviewed = false;

    /** @var list<array{userId: int, name: string, readiness: string, label: string}> */
    public array $members = [];

    public ?int $planId = null;

    public ?string $planStatus = null;

    public bool $downloadable = false;

    public string $generationError = '';

    public function mount(
        ShowPlanWindowReadiness $show,
        ShowActiveDietPlan $active,
        ShowPendingDietPlan $pending,
    ): void {
        $userId = $this->userId();
        $this->hasHousehold = $show->handle($userId) !== null;
        $this->activePlanGeneratedOn = $active->handle($userId)?->generatedAt->format('d/m/Y');
        $this->restorePending($pending);
    }

    public function selectAllDays(): void
    {
        $this->days = array_keys(self::WEEKDAYS);
    }

    public function review(ShowPlanWindowReadiness $show, ShowPendingDietPlan $pending): void
    {
        $this->reviewed = false;
        $this->members = [];
        $this->resetPlan();
        $this->restorePending($pending);

        $this->validate($this->rules());

        $view = $show->handle($this->userId());

        if ($view === null) {
            $this->hasHousehold = false;

            return;
        }

        $this->hasHousehold = true;
        $this->members = array_map(
            fn (PlanWindowMemberView $member): array => [
                'userId' => $member->userId->value,
                'name' => $member->name,
                'readiness' => $member->readiness->value,
                'label' => $this->label($member->readiness),
            ],
            $view->members,
        );
        $this->reviewed = true;
    }

    public function generate(
        RequestDietPlan $request,
        QueueDietPlanGeneration $queue,
        ShowDietPlanProgress $progress,
    ): void {
        $this->generationError = '';
        $this->validate($this->rules());

        if (! $this->canGenerate()) {
            return;
        }

        try {
            $ticket = $request->handle(
                $this->userId(),
                $this->durationDays(),
                $this->days,
            );
            $this->planId = $ticket->id->value;
            $this->planStatus = $ticket->status->value;
            $this->downloadable = false;

            if ($ticket->created) {
                $queue->handle($ticket->id);
            }
        } catch (ProgressAnalysisPending) {
            $this->generationError = 'Espera al análisis del último peso.';
        } catch (DomainException) {
            $this->generationError = 'No se ha podido generar la dieta.';
        }

        $this->refreshPlan($progress);
    }

    public function refreshPlan(ShowDietPlanProgress $progress): void
    {
        if ($this->planId === null) {
            return;
        }

        try {
            $view = $progress->handle($this->userId(), new DietPlanId($this->planId));
        } catch (DietPlanNotFound|NotHouseholdMember) {
            $this->resetPlan();

            return;
        }

        $this->planStatus = $view->status->value;
        $this->downloadable = $view->downloadable;
    }

    public function canGenerate(): bool
    {
        if (! $this->reviewed || $this->members === []) {
            return false;
        }

        foreach ($this->members as $member) {
            if ($member['readiness'] !== MemberSnapshotReadiness::Current->value) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public function durations(): array
    {
        return self::DURATIONS;
    }

    /**
     * @return array<string, string>
     */
    public function weekdays(): array
    {
        return self::WEEKDAYS;
    }

    private function label(MemberSnapshotReadiness $readiness): string
    {
        return match ($readiness) {
            MemberSnapshotReadiness::MissingProfile => 'Sin perfil',
            MemberSnapshotReadiness::MissingSnapshot => 'Sin peso',
            MemberSnapshotReadiness::Stale => 'Caducado',
            MemberSnapshotReadiness::Current => 'Vigente',
        };
    }

    private function userId(): UserId
    {
        return new UserId((int) Auth::id());
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'duration' => ['required', 'in:'.implode(',', array_keys(self::DURATIONS))],
            'customDays' => ['exclude_unless:duration,custom', 'required', 'integer', 'min:1', 'max:28'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['in:'.implode(',', array_keys(self::WEEKDAYS))],
        ];
    }

    private function durationDays(): int
    {
        return match ($this->duration) {
            'weekly' => 7,
            'biweekly' => 14,
            default => (int) $this->customDays,
        };
    }

    private function restorePending(ShowPendingDietPlan $pending): void
    {
        $progress = $pending->handle($this->userId());

        if ($progress === null) {
            return;
        }

        $this->planId = $progress->id->value;
        $this->planStatus = $progress->status->value;
        $this->downloadable = $progress->downloadable;
    }

    private function resetPlan(): void
    {
        $this->planId = null;
        $this->planStatus = null;
        $this->downloadable = false;
        $this->generationError = '';
    }
}
