<?php

declare(strict_types=1);

namespace App\Application\Preference;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class AddFoodExclude
{
    public function __construct(
        private HouseholdRepository $households,
        private FoodPreferenceRepository $preferences,
    ) {}

    public function handle(UserId $actorId, string $name, ExclusionReason $reason): FoodExclude
    {
        return $this->preferences->addExclude(
            FoodExclude::create($this->householdIdFor($actorId), $actorId, new FoodName($name), $reason),
        );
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
