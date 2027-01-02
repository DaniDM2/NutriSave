<?php

declare(strict_types=1);

namespace Tests\Feature\Persistence;

use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\DietPlanAlreadyExists;
use App\Domain\Diet\MealSlot;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\DietPlanServing;
use App\Domain\Diet\ValueObjects\Grams;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Persistence\Eloquent\EloquentDietPlanRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentHouseholdRepository;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentDietPlanRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private const HASH_A = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const HASH_B = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private const HASH_C = 'cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc';

    private const HASH_D = 'dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddd';

    public function test_it_inserts_a_pending_plan_and_returns_the_postgres_id(): void
    {
        $owner = User::factory()->create();
        $householdId = $this->householdId($owner);
        $plan = $this->pending($householdId, self::HASH_A);

        $saved = $this->repository()->save($plan);

        $this->assertNull($plan->id);
        $this->assertNotNull($saved->id);
        $this->assertGreaterThan(0, $saved->id->value);
        $this->assertSame([], $saved->servings);
        $this->assertDatabaseHas('diet_plans', [
            'id' => $saved->id->value,
            'household_id' => $householdId->value,
            'input_hash' => self::HASH_A,
            'duration_days' => 7,
            'status' => 'pending',
            'menu_json' => null,
            'pdf_path' => null,
        ]);
        $this->assertDatabaseCount('diet_plan_servings', 0);

        $found = $this->repository()->findByHouseholdAndHash($householdId, new InputHash(self::HASH_A));

        $this->assertNotNull($found);
        $this->assertSame($saved->id->value, $found->id?->value);
        $this->assertSame([Weekday::Monday, Weekday::Wednesday, Weekday::Friday], $found->weekdays);
        $this->assertSame(DietPlanStatus::Pending, $found->status);
    }

    public function test_it_allows_the_same_hash_in_another_household(): void
    {
        $first = $this->householdId(User::factory()->create(), 'Casa Ada');
        $second = $this->householdId(User::factory()->create(), 'Casa Bob');
        $repository = $this->repository();

        $repository->save($this->pending($first, self::HASH_A));
        $saved = $repository->save($this->pending($second, self::HASH_A));

        $this->assertSame($second->value, $saved->householdId->value);
        $this->assertNotNull($repository->findByHouseholdAndHash($first, new InputHash(self::HASH_A)));
        $this->assertNotNull($repository->findByHouseholdAndHash($second, new InputHash(self::HASH_A)));
        $this->assertDatabaseCount('diet_plans', 2);
    }

    public function test_it_rejects_a_duplicate_hash_in_the_same_household(): void
    {
        $householdId = $this->householdId(User::factory()->create());
        $repository = $this->repository();
        $repository->save($this->pending($householdId, self::HASH_A));

        $this->expectException(DietPlanAlreadyExists::class);

        $repository->save($this->pending($householdId, self::HASH_A));
    }

    public function test_it_returns_null_when_the_hash_or_id_is_missing(): void
    {
        $householdId = $this->householdId(User::factory()->create());
        $repository = $this->repository();
        $saved = $repository->save($this->pending($householdId, self::HASH_A));

        $this->assertNull($repository->findByHouseholdAndHash($householdId, new InputHash(self::HASH_B)));
        $this->assertNotNull($saved->id);
        $this->assertNull($repository->findById(new DietPlanId($saved->id->value + 1)));
    }

    public function test_it_replaces_servings_when_a_pending_plan_is_updated(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $householdId = $this->householdId($owner, 'Casa Ada', $member);
        $repository = $this->repository();
        $pending = $repository->save($this->pending($householdId, self::HASH_A));
        $this->assertNotNull($pending->id);

        $menu = '{"days":[{"label":"Lunes"}]}';
        $ready = new DietPlan(
            $householdId,
            new InputHash(self::HASH_A),
            7,
            [Weekday::Monday, Weekday::Wednesday, Weekday::Friday],
            DietPlanStatus::Ready,
            $menu,
            'diet-plans/1/plan.pdf',
            [
                new DietPlanServing(0, ' Lunes ', MealSlot::Breakfast, new FoodName('Avena'), new UserId((int) $owner->id), new Grams(60)),
                new DietPlanServing(0, 'Lunes', MealSlot::Breakfast, new FoodName('Avena'), new UserId((int) $member->id), new Grams(40)),
            ],
            $pending->id,
        );

        $saved = $repository->save($ready);
        $found = $repository->findById($pending->id);

        $this->assertSame($pending->id->value, $saved->id?->value);
        $this->assertNotNull($found);
        $this->assertSame(DietPlanStatus::Ready, $found->status);
        $this->assertSame($menu, $found->menuJson);
        $this->assertSame('diet-plans/1/plan.pdf', $found->pdfPath);
        $this->assertCount(2, $found->servings);
        $this->assertSame('Lunes', $found->servings[0]->dayLabel);
        $this->assertSame(60, $found->servings[0]->grams->value);
        $this->assertSame((int) $owner->id, $found->servings[0]->memberId->value);
        $this->assertSame(40, $found->servings[1]->grams->value);
        $this->assertDatabaseCount('diet_plan_servings', 2);

        $replaced = new DietPlan(
            $householdId,
            new InputHash(self::HASH_A),
            7,
            [Weekday::Monday],
            DietPlanStatus::Ready,
            $menu,
            'diet-plans/1/plan.pdf',
            [
                new DietPlanServing(0, 'Lunes', MealSlot::Lunch, new FoodName('Arroz'), new UserId((int) $owner->id), new Grams(180)),
            ],
            $pending->id,
        );
        $repository->save($replaced);
        $after = $repository->findById($pending->id);

        $this->assertNotNull($after);
        $this->assertCount(1, $after->servings);
        $this->assertSame('Arroz', $after->servings[0]->food->value);
        $this->assertSame(MealSlot::Lunch, $after->servings[0]->meal);
        $this->assertDatabaseCount('diet_plan_servings', 1);
    }

    public function test_it_returns_null_when_the_household_has_no_ready_plan(): void
    {
        $householdId = $this->householdId(User::factory()->create());
        $repository = $this->repository();
        $repository->save($this->pending($householdId, self::HASH_A));

        $this->assertNull($repository->findLatestReadyByHousehold($householdId));
    }

    public function test_it_returns_the_latest_ready_plan_by_date_then_by_id(): void
    {
        $householdId = $this->householdId(User::factory()->create());
        $otherHouseholdId = $this->householdId(User::factory()->create(), 'Casa Bob');
        $repository = $this->repository();

        $this->travelTo(new DateTimeImmutable('2026-12-10 10:00:00'));
        $sameDayLowerId = $repository->save($this->ready($householdId, self::HASH_A));
        $latestReady = $repository->save($this->ready($householdId, self::HASH_B));

        $this->travelTo(new DateTimeImmutable('2026-12-01 10:00:00'));
        $olderWithHigherId = $repository->save($this->ready($householdId, self::HASH_C));

        $this->travelTo(new DateTimeImmutable('2026-12-16 10:00:00'));
        $newerPending = $repository->save($this->pending($householdId, self::HASH_D));
        $repository->save($this->ready($otherHouseholdId, self::HASH_A));

        $found = $repository->findLatestReadyByHousehold($householdId);

        $this->assertNotNull($sameDayLowerId->id);
        $this->assertNotNull($latestReady->id);
        $this->assertNotNull($olderWithHigherId->id);
        $this->assertNotNull($newerPending->id);
        $this->assertGreaterThan($latestReady->id->value, $olderWithHigherId->id->value);
        $this->assertSame('2026-12-10 10:00:00', $latestReady->generatedAt?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 10:00:00', $olderWithHigherId->generatedAt?->format('Y-m-d H:i:s'));
        $this->assertNotNull($found);
        $this->assertSame($latestReady->id->value, $found->id?->value);
        $this->assertSame(DietPlanStatus::Ready, $found->status);
        $this->assertSame('2026-12-10 10:00:00', $found->generatedAt?->format('Y-m-d H:i:s'));
        $this->assertSame(
            '2026-12-01 10:00:00',
            $repository->findById($olderWithHigherId->id)?->generatedAt?->format('Y-m-d H:i:s'),
        );
        $this->assertSame(
            '2026-12-16 10:00:00',
            $repository->findById($newerPending->id)?->generatedAt?->format('Y-m-d H:i:s'),
        );
    }

    public function test_it_returns_the_plans_of_one_household(): void
    {
        $householdId = $this->householdId(User::factory()->create());
        $otherHouseholdId = $this->householdId(User::factory()->create(), 'Casa Bob');
        $repository = $this->repository();
        $first = $repository->save($this->pending($householdId, self::HASH_A));
        $second = $repository->save($this->ready($householdId, self::HASH_B));
        $repository->save($this->ready($otherHouseholdId, self::HASH_A));

        $found = $repository->findByHousehold($householdId);
        $ids = array_map(
            fn (DietPlan $plan): ?int => $plan->id?->value,
            $found,
        );

        $this->assertNotNull($first->id);
        $this->assertNotNull($second->id);
        $this->assertCount(2, $found);
        $this->assertContains($first->id->value, $ids);
        $this->assertContains($second->id->value, $ids);
        $this->assertSame([], $repository->findByHousehold(new HouseholdId($otherHouseholdId->value + 99)));
    }

    private function repository(): EloquentDietPlanRepository
    {
        return new EloquentDietPlanRepository;
    }

    private function pending(HouseholdId $householdId, string $hash): DietPlan
    {
        return new DietPlan(
            $householdId,
            new InputHash($hash),
            7,
            [Weekday::Monday, Weekday::Wednesday, Weekday::Friday],
            DietPlanStatus::Pending,
            null,
            null,
            [],
        );
    }

    private function ready(HouseholdId $householdId, string $hash): DietPlan
    {
        return new DietPlan(
            $householdId,
            new InputHash($hash),
            7,
            [Weekday::Monday, Weekday::Wednesday, Weekday::Friday],
            DietPlanStatus::Ready,
            '{"days":[]}',
            null,
            [],
        );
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
