<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Preference;

use App\Application\Preference\AddFoodExclude;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\Exceptions\DuplicateFoodExclude;
use App\Domain\Preference\Exceptions\InvalidFoodName;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class AddFoodExcludeTest extends TestCase
{
    public function test_it_adds_a_trimmed_exclude_for_the_actor(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $household = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $saved = (new AddFoodExclude($households, $preferences))->handle(
            $ownerId,
            '  Leche  ',
            ExclusionReason::Allergy,
        );

        $this->assertNotNull($saved->id);
        $this->assertSame('Leche', $saved->name->value);
        $this->assertSame($ownerId->value, $saved->userId->value);
        $this->assertSame(ExclusionReason::Allergy, $saved->reason);
        $this->assertNotNull($household->id);
        $listed = $preferences->listExcludesForUser($household->id, $ownerId);
        $this->assertCount(1, $listed);
        $this->assertSame($saved->id->value, $listed[0]->id?->value);
    }

    public function test_it_rejects_a_user_without_a_household(): void
    {
        $this->expectException(NotHouseholdMember::class);

        (new AddFoodExclude(
            new InMemoryHouseholdRepository,
            new InMemoryFoodPreferenceRepository,
        ))->handle(new UserId(1), 'Leche', ExclusionReason::Dislike);
    }

    public function test_it_rejects_an_invalid_name(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $this->expectException(InvalidFoodName::class);

        (new AddFoodExclude($households, new InMemoryFoodPreferenceRepository))->handle(
            $ownerId,
            '   ',
            ExclusionReason::Dislike,
        );
    }

    public function test_it_rejects_a_duplicate_exclude_for_the_same_user_ignoring_case(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));
        $add = new AddFoodExclude($households, $preferences);
        $add->handle($ownerId, 'Leche', ExclusionReason::Allergy);

        $this->expectException(DuplicateFoodExclude::class);

        $add->handle($ownerId, '  leche  ', ExclusionReason::Dislike);
    }

    public function test_it_allows_the_same_name_as_a_household_include(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $household = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));
        $this->assertNotNull($household->id);
        $preferences->addInclude(FoodInclude::create($household->id, new FoodName('Tomate')));

        $saved = (new AddFoodExclude($households, $preferences))->handle(
            $ownerId,
            'Tomate',
            ExclusionReason::Dislike,
        );

        $this->assertSame('Tomate', $saved->name->value);
        $this->assertCount(1, $preferences->listIncludes($household->id));
        $this->assertCount(1, $preferences->listExcludesForUser($household->id, $ownerId));
    }

    public function test_it_allows_the_same_name_as_another_member_exclude(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $household = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );
        $this->assertNotNull($household->id);
        $preferences->addExclude(FoodExclude::create(
            $household->id,
            $memberId,
            new FoodName('Leche'),
            ExclusionReason::Allergy,
        ));

        $saved = (new AddFoodExclude($households, $preferences))->handle(
            $ownerId,
            'Leche',
            ExclusionReason::Dislike,
        );

        $this->assertSame($ownerId->value, $saved->userId->value);
        $this->assertCount(1, $preferences->listExcludesForUser($household->id, $memberId));
        $this->assertCount(1, $preferences->listExcludesForUser($household->id, $ownerId));
    }
}
