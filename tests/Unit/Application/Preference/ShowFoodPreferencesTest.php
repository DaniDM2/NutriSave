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
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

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

        $view = (new ShowFoodPreferences($households, new InMemoryFoodPreferenceRepository))->handle($ownerId);

        $this->assertNotNull($view);
        $this->assertSame([], $view->includes);
        $this->assertSame([], $view->excludes);
    }

    public function test_it_returns_household_includes_and_only_the_actor_excludes(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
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

        $view = (new ShowFoodPreferences($households, $preferences))->handle($memberId);

        $this->assertNotNull($view);
        $this->assertCount(1, $view->includes);
        $this->assertSame('Tomate', $view->includes[0]->name);
        $this->assertNotNull($view->includes[0]->id);
        $this->assertCount(1, $view->excludes);
        $this->assertSame('Pescado', $view->excludes[0]->name);
        $this->assertSame(ExclusionReason::Dislike, $view->excludes[0]->reason);
    }

    private function useCase(): ShowFoodPreferences
    {
        return new ShowFoodPreferences(
            new InMemoryHouseholdRepository,
            new InMemoryFoodPreferenceRepository,
        );
    }
}
