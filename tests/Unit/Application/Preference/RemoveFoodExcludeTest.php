<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Preference;

use App\Application\Preference\RemoveFoodExclude;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\Exceptions\FoodPreferenceNotFound;
use App\Domain\Preference\Exceptions\InvalidFoodPreferenceId;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class RemoveFoodExcludeTest extends TestCase
{
    public function test_it_removes_the_actor_exclude(): void
    {
        [$households, $preferences, $ownerId, $householdId] = $this->memberHousehold();
        $exclude = $preferences->addExclude(FoodExclude::create(
            $householdId,
            $ownerId,
            new FoodName('Leche'),
            ExclusionReason::Allergy,
        ));
        $this->assertNotNull($exclude->id);

        (new RemoveFoodExclude($households, $preferences))->handle($ownerId, $exclude->id->value);

        $this->assertSame([], $preferences->listExcludesForUser($householdId, $ownerId));
    }

    public function test_it_does_not_remove_another_member_exclude(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $household = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );
        $this->assertNotNull($household->id);
        $exclude = $preferences->addExclude(FoodExclude::create(
            $household->id,
            $memberId,
            new FoodName('Pescado'),
            ExclusionReason::Dislike,
        ));
        $this->assertNotNull($exclude->id);

        try {
            (new RemoveFoodExclude($households, $preferences))->handle($ownerId, $exclude->id->value);
            $this->fail('Expected FoodPreferenceNotFound.');
        } catch (FoodPreferenceNotFound) {
        }

        $this->assertCount(1, $preferences->listExcludesForUser($household->id, $memberId));
    }

    public function test_it_rejects_an_unknown_exclude(): void
    {
        [$households, $preferences, $ownerId] = $this->memberHousehold();

        $this->expectException(FoodPreferenceNotFound::class);

        (new RemoveFoodExclude($households, $preferences))->handle($ownerId, 40);
    }

    public function test_it_does_not_remove_an_include_when_given_its_id(): void
    {
        [$households, $preferences, $ownerId, $householdId] = $this->memberHousehold();
        $include = $preferences->addInclude(FoodInclude::create($householdId, new FoodName('Tomate')));
        $this->assertNotNull($include->id);

        try {
            (new RemoveFoodExclude($households, $preferences))->handle($ownerId, $include->id->value);
            $this->fail('Expected FoodPreferenceNotFound.');
        } catch (FoodPreferenceNotFound) {
        }

        $this->assertCount(1, $preferences->listIncludes($householdId));
    }

    public function test_it_rejects_a_user_without_a_household(): void
    {
        $this->expectException(NotHouseholdMember::class);

        (new RemoveFoodExclude(
            new InMemoryHouseholdRepository,
            new InMemoryFoodPreferenceRepository,
        ))->handle(new UserId(1), 1);
    }

    public function test_it_rejects_an_invalid_id(): void
    {
        [$households, $preferences, $ownerId] = $this->memberHousehold();

        $this->expectException(InvalidFoodPreferenceId::class);

        (new RemoveFoodExclude($households, $preferences))->handle($ownerId, 0);
    }

    /**
     * @return array{InMemoryHouseholdRepository, InMemoryFoodPreferenceRepository, UserId, HouseholdId}
     */
    private function memberHousehold(): array
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $household = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));
        $this->assertNotNull($household->id);

        return [$households, $preferences, $ownerId, $household->id];
    }
}
