<?php

declare(strict_types=1);

namespace App\Application\Preference;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\ValueObjects\HouseholdMember;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class ShowFoodPreferences
{
    public function __construct(
        private HouseholdRepository $households,
        private FoodPreferenceRepository $preferences,
        private UserDirectory $users,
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

        $records = $this->users->findByIds(
            array_map(
                fn (HouseholdMember $member): UserId => $member->userId,
                $household->members,
            ),
        );
        $excludes = [];

        foreach ($household->members as $member) {
            foreach ($this->preferences->listExcludesForUser($household->id, $member->userId) as $exclude) {
                if ($exclude->id === null) {
                    continue;
                }

                $record = $records[$exclude->userId->value] ?? null;
                $excludes[] = new FoodExcludeView(
                    $exclude->id,
                    $exclude->name->value,
                    $exclude->reason,
                    $exclude->userId,
                    $record === null ? '' : $record->name,
                );
            }
        }

        return new FoodPreferencesView($includes, $excludes);
    }
}
