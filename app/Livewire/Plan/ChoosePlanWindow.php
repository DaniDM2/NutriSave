<?php

declare(strict_types=1);

namespace App\Livewire\Plan;

use App\Application\Plan\MemberSnapshotReadiness;
use App\Application\Plan\PlanWindowMemberView;
use App\Application\Plan\ShowPlanWindowReadiness;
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

    public bool $reviewed = false;

    /** @var list<array{userId: int, name: string, readiness: string, label: string}> */
    public array $members = [];

    public function mount(ShowPlanWindowReadiness $show): void
    {
        $this->hasHousehold = $show->handle($this->userId()) !== null;
    }

    public function review(ShowPlanWindowReadiness $show): void
    {
        $this->reviewed = false;
        $this->members = [];

        $this->validate([
            'duration' => ['required', 'in:'.implode(',', array_keys(self::DURATIONS))],
            'customDays' => ['exclude_unless:duration,custom', 'required', 'integer', 'min:1', 'max:28'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['in:'.implode(',', array_keys(self::WEEKDAYS))],
        ]);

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
}
