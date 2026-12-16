<?php

declare(strict_types=1);

namespace Tests\Feature\Persistence;

use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\Exceptions\DuplicateFoodExclude;
use App\Domain\Preference\Exceptions\DuplicateFoodInclude;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Persistence\Eloquent\EloquentFoodPreferenceRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentHouseholdRepository;
use App\Models\FoodPreference;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentFoodPreferenceRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_saves_an_include_and_lists_it_for_that_household(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $include = FoodInclude::create($householdId, new FoodName('  Tomate  '));

        $persisted = $this->repository()->addInclude($include);

        $this->assertNull($include->id);
        $this->assertNotNull($persisted->id);
        $this->assertGreaterThan(0, $persisted->id->value);
        $this->assertSame($householdId->value, $persisted->householdId->value);
        $this->assertSame('Tomate', $persisted->name->value);
        $this->assertDatabaseHas('food_preferences', [
            'id' => $persisted->id->value,
            'household_id' => $householdId->value,
            'user_id' => null,
            'kind' => 'include',
            'name' => 'Tomate',
            'reason' => null,
        ]);

        $listed = $this->repository()->listIncludes($householdId);

        $this->assertCount(1, $listed);
        $this->assertSame($persisted->id->value, $listed[0]->id?->value);
        $this->assertSame('Tomate', $listed[0]->name->value);
    }

    public function test_it_lists_includes_only_for_the_requested_household(): void
    {
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();
        $firstHouseholdId = $this->householdId($firstOwner, 'Casa Ada');
        $secondHouseholdId = $this->householdId($secondOwner, 'Casa Bob');
        $repository = $this->repository();

        $repository->addInclude(FoodInclude::create($firstHouseholdId, new FoodName('Tomate')));
        $repository->addInclude(FoodInclude::create($secondHouseholdId, new FoodName('Tomate')));

        $listed = $repository->listIncludes($firstHouseholdId);

        $this->assertCount(1, $listed);
        $this->assertSame($firstHouseholdId->value, $listed[0]->householdId->value);
    }

    public function test_it_removes_an_include(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $repository = $this->repository();
        $persisted = $repository->addInclude(FoodInclude::create($householdId, new FoodName('Tomate')));

        $this->assertNotNull($persisted->id);
        $repository->removeInclude($persisted->id);

        $this->assertSame([], $repository->listIncludes($householdId));
        $this->assertDatabaseMissing('food_preferences', [
            'id' => $persisted->id->value,
        ]);
    }

    public function test_it_rejects_a_duplicate_include_ignoring_case(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $repository = $this->repository();
        $repository->addInclude(FoodInclude::create($householdId, new FoodName('Jamón')));

        $this->expectException(DuplicateFoodInclude::class);

        $repository->addInclude(FoodInclude::create($householdId, new FoodName('  jamón  ')));
    }

    public function test_it_saves_an_exclude_and_lists_it_for_that_user(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $householdId = $this->householdId($owner, 'Casa Ada', $member);
        $ownerId = new UserId((int) $owner->id);
        $memberId = new UserId((int) $member->id);
        $repository = $this->repository();

        $ownerExclude = $repository->addExclude(FoodExclude::create(
            $householdId,
            $ownerId,
            new FoodName('  Leche  '),
            ExclusionReason::Allergy,
        ));
        $repository->addExclude(FoodExclude::create(
            $householdId,
            $memberId,
            new FoodName('Leche'),
            ExclusionReason::Dislike,
        ));

        $this->assertNotNull($ownerExclude->id);
        $this->assertSame('Leche', $ownerExclude->name->value);
        $this->assertSame(ExclusionReason::Allergy, $ownerExclude->reason);
        $this->assertDatabaseHas('food_preferences', [
            'id' => $ownerExclude->id->value,
            'household_id' => $householdId->value,
            'user_id' => $owner->id,
            'kind' => 'exclude',
            'name' => 'Leche',
            'reason' => ExclusionReason::Allergy->value,
        ]);

        $listed = $repository->listExcludesForUser($householdId, $ownerId);

        $this->assertCount(1, $listed);
        $this->assertSame($ownerExclude->id->value, $listed[0]->id?->value);
        $this->assertSame($ownerId->value, $listed[0]->userId->value);
        $this->assertSame(ExclusionReason::Allergy, $listed[0]->reason);
    }

    public function test_it_removes_an_exclude_without_deleting_an_include(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $ownerId = new UserId((int) $owner->id);
        $repository = $this->repository();
        $include = $repository->addInclude(FoodInclude::create($householdId, new FoodName('Leche')));
        $exclude = $repository->addExclude(FoodExclude::create(
            $householdId,
            $ownerId,
            new FoodName('Leche'),
            ExclusionReason::Dislike,
        ));

        $this->assertNotNull($include->id);
        $this->assertNotNull($exclude->id);
        $repository->removeExclude($include->id);
        $repository->removeInclude($exclude->id);

        $this->assertCount(1, $repository->listIncludes($householdId));
        $this->assertCount(1, $repository->listExcludesForUser($householdId, $ownerId));

        $repository->removeExclude($exclude->id);

        $this->assertSame([], $repository->listExcludesForUser($householdId, $ownerId));
        $this->assertCount(1, $repository->listIncludes($householdId));
        $this->assertDatabaseMissing('food_preferences', [
            'id' => $exclude->id->value,
        ]);
    }

    public function test_it_rejects_a_duplicate_exclude_ignoring_case(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $ownerId = new UserId((int) $owner->id);
        $repository = $this->repository();
        $repository->addExclude(FoodExclude::create(
            $householdId,
            $ownerId,
            new FoodName('Gluten'),
            ExclusionReason::Allergy,
        ));

        $this->expectException(DuplicateFoodExclude::class);

        $repository->addExclude(FoodExclude::create(
            $householdId,
            $ownerId,
            new FoodName('  gluten  '),
            ExclusionReason::Dislike,
        ));
    }

    public function test_it_keeps_an_include_and_an_exclude_that_share_a_name(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $ownerId = new UserId((int) $owner->id);
        $repository = $this->repository();

        $repository->addInclude(FoodInclude::create($householdId, new FoodName('Leche')));
        $repository->addExclude(FoodExclude::create(
            $householdId,
            $ownerId,
            new FoodName('Leche'),
            ExclusionReason::Allergy,
        ));

        $this->assertCount(1, $repository->listIncludes($householdId));
        $this->assertCount(1, $repository->listExcludesForUser($householdId, $ownerId));
        $this->assertDatabaseCount('food_preferences', 2);
    }

    public function test_it_rejects_a_row_that_breaks_the_include_or_exclude_shape(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $rejected = 0;

        foreach ([
            [
                'household_id' => $householdId->value,
                'user_id' => $owner->id,
                'kind' => 'include',
                'name' => 'Tomate',
                'reason' => ExclusionReason::Allergy->value,
            ],
            [
                'household_id' => $householdId->value,
                'user_id' => null,
                'kind' => 'exclude',
                'name' => 'Gluten',
                'reason' => ExclusionReason::Allergy->value,
            ],
        ] as $row) {
            try {
                FoodPreference::query()->create($row);
            } catch (QueryException) {
                $rejected++;
            }
        }

        $this->assertSame(2, $rejected);
        $this->assertDatabaseCount('food_preferences', 0);
    }

    private function repository(): EloquentFoodPreferenceRepository
    {
        return new EloquentFoodPreferenceRepository;
    }

    private function householdId(User $owner, string $name = 'Casa Ada', User ...$members): HouseholdId
    {
        $households = new EloquentHouseholdRepository;
        $household = $households->save(
            Household::create(new HouseholdName($name), new UserId((int) $owner->id)),
        );

        foreach ($members as $member) {
            $household = $households->save($household->addMember(new UserId((int) $member->id)));
        }

        $this->assertNotNull($household->id);

        return $household->id;
    }
}
