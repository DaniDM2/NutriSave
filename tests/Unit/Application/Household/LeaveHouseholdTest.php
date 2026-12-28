<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Household;

use App\Application\Household\LeaveHousehold;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\MemberRole;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;

class LeaveHouseholdTest extends TestCase
{
    public function test_it_removes_a_member_from_the_household(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );

        (new LeaveHousehold($households, new InMemoryDietPlanRepository, new InMemoryDietPlanPdfStore))->handle($memberId);

        $household = $households->findByUserId($ownerId);

        $this->assertNotNull($household);
        $this->assertFalse($household->hasMember($memberId));
        $this->assertTrue($household->isOwner($ownerId));
        $this->assertNull($households->findByUserId($memberId));
    }

    public function test_it_deletes_the_household_when_the_sole_owner_leaves(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $saved = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        (new LeaveHousehold($households, new InMemoryDietPlanRepository, new InMemoryDietPlanPdfStore))->handle($ownerId);

        $this->assertNotNull($saved->id);
        $this->assertNull($households->findById($saved->id));
        $this->assertNull($households->findByUserId($ownerId));
    }

    public function test_it_promotes_the_next_member_when_the_owner_leaves_with_others(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $secondId = new UserId(2);
        $thirdId = new UserId(3);
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)
                ->addMember($secondId)
                ->addMember($thirdId),
        );

        (new LeaveHousehold($households, new InMemoryDietPlanRepository, new InMemoryDietPlanPdfStore))->handle($ownerId);

        $household = $households->findByUserId($secondId);

        $this->assertNotNull($household);
        $this->assertNull($households->findByUserId($ownerId));
        $this->assertTrue($household->isOwner($secondId));
        $this->assertFalse($household->isOwner($thirdId));
        $this->assertSame(MemberRole::Member, $household->members[1]->role);
        $this->assertCount(2, $household->members);
    }

    public function test_it_rejects_a_user_who_is_not_in_a_household(): void
    {
        $this->expectException(NotHouseholdMember::class);

        (new LeaveHousehold(
            new InMemoryHouseholdRepository,
            new InMemoryDietPlanRepository,
            new InMemoryDietPlanPdfStore,
        ))->handle(new UserId(1));
    }

    public function test_it_deletes_household_pdfs_when_the_sole_owner_leaves(): void
    {
        $households = new InMemoryHouseholdRepository;
        $plans = new InMemoryDietPlanRepository;
        $files = new InMemoryDietPlanPdfStore;
        $ownerId = new UserId(1);
        $saved = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));
        $other = $households->save(Household::create(new HouseholdName('Casa Bob'), new UserId(2)));
        $this->assertNotNull($saved->id);
        $this->assertNotNull($other->id);
        $path = $this->storeReadyPdf($plans, $files, $saved->id, str_repeat('a', 64));
        $otherPath = $this->storeReadyPdf($plans, $files, $other->id, str_repeat('b', 64));

        (new LeaveHousehold($households, $plans, $files))->handle($ownerId);

        $this->assertFalse($files->exists($path));
        $this->assertTrue($files->exists($otherPath));
        $this->assertNull($households->findById($saved->id));
    }

    public function test_it_keeps_household_pdfs_when_a_member_leaves(): void
    {
        $households = new InMemoryHouseholdRepository;
        $plans = new InMemoryDietPlanRepository;
        $files = new InMemoryDietPlanPdfStore;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $saved = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );
        $this->assertNotNull($saved->id);
        $path = $this->storeReadyPdf($plans, $files, $saved->id, str_repeat('a', 64));

        (new LeaveHousehold($households, $plans, $files))->handle($memberId);

        $this->assertTrue($files->exists($path));
        $this->assertNotNull($households->findById($saved->id));
    }

    public function test_it_keeps_household_pdfs_when_the_owner_leaves_with_others(): void
    {
        $households = new InMemoryHouseholdRepository;
        $plans = new InMemoryDietPlanRepository;
        $files = new InMemoryDietPlanPdfStore;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $saved = $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );
        $this->assertNotNull($saved->id);
        $path = $this->storeReadyPdf($plans, $files, $saved->id, str_repeat('a', 64));

        (new LeaveHousehold($households, $plans, $files))->handle($ownerId);

        $this->assertTrue($files->exists($path));
        $this->assertTrue($households->findByUserId($memberId)?->isOwner($memberId) ?? false);
    }

    private function storeReadyPdf(
        InMemoryDietPlanRepository $plans,
        InMemoryDietPlanPdfStore $files,
        HouseholdId $householdId,
        string $hash,
    ): string {
        $path = 'diet-plans/'.$householdId->value.'/1.pdf';
        $plans->save(new DietPlan(
            $householdId,
            new InputHash($hash),
            7,
            [Weekday::Monday],
            DietPlanStatus::Ready,
            '{}',
            $path,
            [],
        ));
        $files->put($path, '%PDF-stored');

        return $path;
    }
}
