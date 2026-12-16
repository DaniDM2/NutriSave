<?php

declare(strict_types=1);

namespace App\Livewire\Preferences;

use App\Application\Preference\AddFoodExclude;
use App\Application\Preference\AddFoodInclude;
use App\Application\Preference\FoodExcludeView;
use App\Application\Preference\FoodIncludeView;
use App\Application\Preference\RemoveFoodExclude;
use App\Application\Preference\RemoveFoodInclude;
use App\Application\Preference\ShowFoodPreferences;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Preference\Exceptions\DuplicateFoodExclude;
use App\Domain\Preference\Exceptions\DuplicateFoodInclude;
use App\Domain\Preference\Exceptions\FoodPreferenceNotFound;
use App\Domain\Preference\Exceptions\InvalidFoodName;
use App\Domain\Preference\Exceptions\InvalidFoodPreferenceId;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Preferencias')]
class ManageFoodPreferences extends Component
{
    public string $includeName = '';

    public string $excludeName = '';

    public string $excludeReason = '';

    public string $status = '';

    public bool $hasHousehold = false;

    /** @var list<array{id: int, name: string}> */
    public array $includes = [];

    /** @var list<array{id: int, name: string, reason: string, reasonLabel: string, memberName: string, owned: bool}> */
    public array $excludes = [];

    public function mount(ShowFoodPreferences $show): void
    {
        $this->hydrateFrom($show);
    }

    public function addInclude(AddFoodInclude $add, ShowFoodPreferences $show): void
    {
        $this->status = '';
        $this->includeName = trim($this->includeName);
        $this->validate([
            'includeName' => ['required', 'string', 'max:80'],
        ]);

        try {
            $add->handle($this->userId(), $this->includeName);
            $this->includeName = '';
            $this->status = 'Alimento añadido.';
            $this->hydrateFrom($show);
        } catch (NotHouseholdMember) {
            $this->missingHousehold($show);
        } catch (InvalidFoodName) {
            $this->addError('includeName', 'El nombre no es válido.');
        } catch (DuplicateFoodInclude) {
            $this->addError('includeName', 'Ese alimento ya está en el hogar.');
        }
    }

    public function removeInclude(int $preferenceId, RemoveFoodInclude $remove, ShowFoodPreferences $show): void
    {
        $this->status = '';

        try {
            $remove->handle($this->userId(), $preferenceId);
            $this->status = 'Alimento quitado.';
            $this->hydrateFrom($show);
        } catch (NotHouseholdMember) {
            $this->missingHousehold($show);
        } catch (FoodPreferenceNotFound|InvalidFoodPreferenceId) {
            $this->status = 'No encontramos esa preferencia.';
            $this->hydrateFrom($show);
        }
    }

    public function addExclude(AddFoodExclude $add, ShowFoodPreferences $show): void
    {
        $this->status = '';
        $this->excludeName = trim($this->excludeName);
        $this->validate([
            'excludeName' => ['required', 'string', 'max:80'],
            'excludeReason' => ['required', 'in:allergy,dislike'],
        ]);

        try {
            $add->handle($this->userId(), $this->excludeName, ExclusionReason::from($this->excludeReason));
            $this->excludeName = '';
            $this->excludeReason = '';
            $this->status = 'Exclusión añadida.';
            $this->hydrateFrom($show);
        } catch (NotHouseholdMember) {
            $this->missingHousehold($show);
        } catch (InvalidFoodName) {
            $this->addError('excludeName', 'El nombre no es válido.');
        } catch (DuplicateFoodExclude) {
            $this->addError('excludeName', 'Ya excluyes ese alimento.');
        }
    }

    public function removeExclude(int $preferenceId, RemoveFoodExclude $remove, ShowFoodPreferences $show): void
    {
        $this->status = '';

        try {
            $remove->handle($this->userId(), $preferenceId);
            $this->status = 'Exclusión quitada.';
            $this->hydrateFrom($show);
        } catch (NotHouseholdMember) {
            $this->missingHousehold($show);
        } catch (FoodPreferenceNotFound|InvalidFoodPreferenceId) {
            $this->status = 'No encontramos esa preferencia.';
            $this->hydrateFrom($show);
        }
    }

    private function hydrateFrom(ShowFoodPreferences $show): void
    {
        $view = $show->handle($this->userId());
        $this->hasHousehold = $view !== null;

        if ($view === null) {
            $this->includes = [];
            $this->excludes = [];

            return;
        }

        $this->includes = array_map(
            fn (FoodIncludeView $include): array => [
                'id' => $include->id->value,
                'name' => $include->name,
            ],
            $view->includes,
        );
        $this->excludes = array_map(
            fn (FoodExcludeView $exclude): array => [
                'id' => $exclude->id->value,
                'name' => $exclude->name,
                'reason' => $exclude->reason->value,
                'reasonLabel' => $exclude->reason === ExclusionReason::Allergy ? 'Alergia' : 'No me gusta',
                'memberName' => $exclude->memberName,
                'owned' => $exclude->userId->value === $this->userId()->value,
            ],
            $view->excludes,
        );
    }

    private function missingHousehold(ShowFoodPreferences $show): void
    {
        $this->status = 'Crea un hogar para guardar preferencias.';
        $this->hydrateFrom($show);
    }

    private function userId(): UserId
    {
        return new UserId((int) Auth::id());
    }
}
