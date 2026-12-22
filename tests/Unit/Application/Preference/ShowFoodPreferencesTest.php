<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Preference;

use App\Application\Preference\ShowFoodPreferences;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryUserDirectory;

class ShowFoodPreferencesTest extends TestCase
{
    public function test_it_returns_null_when_the_user_has_no_household(): void
    {
        $view = $this->useCase()->handle(new UserId(1));

        $this->assertNull($view);
    }

    public function test_it_returns_empty_lists_when_the_household_has_no_preferences(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $view = (new ShowFoodPreferences($households, new InMemoryFoodPreferenceRepository, new InMemoryUserDirectory))->handle($ownerId);

        $this->assertNotNull($view);
        $this->assertSame([], $view->includes);
        $this->assertSame([], $view->excludes);
    }

    public function test_it_returns_household_includes_and_every_member_exclude(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $users = new InMemoryUserDirectory;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $users->add(new UserRecord($ownerId, 'Ada', 'ada@example.com'));
        $users->add(new UserRecord($memberId, 'Bob', 'bob@example.com'));
        $household = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );
        $this->assertNotNull($household->id);

        $preferences->addInclude(FoodInclude::create($household->id, new FoodName('Tomate')));
        $preferences->addExclude(FoodExclude::create(
            $household->id,
            $ownerId,
            new FoodName('Leche'),
            ExclusionReason::Allergy,
        ));
        $preferences->addExclude(FoodExclude::create(
            $household->id,
            $memberId,
            new FoodName('Pescado'),
            ExclusionReason::Dislike,
        ));

        $view = (new ShowFoodPreferences($households, $preferences, $users))->handle($memberId);

        $this->assertNotNull($view);
        $this->assertCount(1, $view->includes);
        $this->assertSame('Tomate', $view->includes[0]->name);
        $this->assertNotNull($view->includes[0]->id);
        $this->assertCount(2, $view->excludes);
        $this->assertSame('Leche', $view->excludes[0]->name);
        $this->assertSame(ExclusionReason::Allergy, $view->excludes[0]->reason);
        $this->assertSame($ownerId->value, $view->excludes[0]->userId->value);
        $this->assertSame('Ada', $view->excludes[0]->memberName);
        $this->assertSame('Pescado', $view->excludes[1]->name);
        $this->assertSame(ExclusionReason::Dislike, $view->excludes[1]->reason);
        $this->assertSame($memberId->value, $view->excludes[1]->userId->value);
        $this->assertSame('Bob', $view->excludes[1]->memberName);
    }

    private function useCase(): ShowFoodPreferences
    {
        return new ShowFoodPreferences(
            new InMemoryHouseholdRepository,
            new InMemoryFoodPreferenceRepository,
            new InMemoryUserDirectory,
        );
    }
}
