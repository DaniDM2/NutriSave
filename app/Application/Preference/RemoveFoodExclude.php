<?php

declare(strict_types=1);

namespace App\Application\Preference;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Preference\Exceptions\FoodPreferenceNotFound;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class RemoveFoodExclude
{
    public function __construct(
        private HouseholdRepository $households,
        private FoodPreferenceRepository $preferences,
    ) {}

    public function handle(UserId $actorId, int $preferenceId): void
    {
        $householdId = $this->householdIdFor($actorId);
        $id = new FoodPreferenceId($preferenceId);

        foreach ($this->preferences->listExcludesForUser($householdId, $actorId) as $exclude) {
            if ($exclude->id?->value === $id->value) {
                $this->preferences->removeExclude($id);

                return;
            }
        }

        throw new FoodPreferenceNotFound;
    }

    private function householdIdFor(UserId $actorId): HouseholdId
    {
        $household = $this->households->findByUserId($actorId);

        if ($household === null || $household->id === null) {
            throw new NotHouseholdMember;
        }

        return $household->id;
    }
}
