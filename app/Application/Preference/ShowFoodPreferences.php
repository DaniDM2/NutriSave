<?php

declare(strict_types=1);

namespace App\Application\Preference;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ShowFoodPreferences
{
    public function __construct(
        private HouseholdRepository $households,
        private FoodPreferenceRepository $preferences,
    ) {}

    public function handle(UserId $userId): ?FoodPreferencesView
    {
        $household = $this->households->findByUserId($userId);

        if ($household === null || $household->id === null) {
            return null;
        }

        $includes = [];

        foreach ($this->preferences->listIncludes($household->id) as $include) {
            if ($include->id === null) {
                continue;
            }

            $includes[] = new FoodIncludeView($include->id, $include->name->value);
        }

        $excludes = [];

        foreach ($this->preferences->listExcludesForUser($household->id, $userId) as $exclude) {
            if ($exclude->id === null) {
                continue;
            }

            $excludes[] = new FoodExcludeView($exclude->id, $exclude->name->value, $exclude->reason);
        }

        return new FoodPreferencesView($includes, $excludes);
    }
}
