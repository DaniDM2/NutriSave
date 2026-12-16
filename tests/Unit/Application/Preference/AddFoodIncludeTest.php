<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Preference;

use App\Application\Preference\AddFoodInclude;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\Exceptions\DuplicateFoodInclude;
use App\Domain\Preference\Exceptions\InvalidFoodName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryFoodPreferenceRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class AddFoodIncludeTest extends TestCase
{
    public function test_it_adds_a_trimmed_include_for_a_household_member(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $household = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $saved = (new AddFoodInclude($households, $preferences))->handle($ownerId, '  Tomate  ');

        $this->assertNotNull($saved->id);
        $this->assertSame('Tomate', $saved->name->value);
        $this->assertNotNull($household->id);
        $this->assertSame($household->id->value, $saved->householdId->value);
        $listed = $preferences->listIncludes($household->id);
        $this->assertCount(1, $listed);
        $this->assertSame($saved->id->value, $listed[0]->id?->value);
    }

    public function test_it_lets_a_non_owner_add_an_include(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );

        $saved = (new AddFoodInclude($households, $preferences))->handle($memberId, 'Arroz');

        $this->assertSame('Arroz', $saved->name->value);
        $this->assertNotNull($saved->id);
    }

    public function test_it_rejects_a_user_without_a_household(): void
    {
        $this->expectException(NotHouseholdMember::class);

        (new AddFoodInclude(
            new InMemoryHouseholdRepository,
            new InMemoryFoodPreferenceRepository,
        ))->handle(new UserId(1), 'Tomate');
    }

    public function test_it_rejects_an_invalid_name(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $this->expectException(InvalidFoodName::class);

        (new AddFoodInclude($households, new InMemoryFoodPreferenceRepository))->handle($ownerId, '   ');
    }

    public function test_it_rejects_a_duplicate_include_ignoring_case(): void
    {
        $households = new InMemoryHouseholdRepository;
        $preferences = new InMemoryFoodPreferenceRepository;
        $ownerId = new UserId(1);
        $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));
        $add = new AddFoodInclude($households, $preferences);
        $add->handle($ownerId, 'Jamón');

        $this->expectException(DuplicateFoodInclude::class);

        $add->handle($ownerId, '  jamón  ');
    }
}
