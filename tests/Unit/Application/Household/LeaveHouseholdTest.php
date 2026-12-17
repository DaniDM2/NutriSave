<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Household;

use App\Application\Household\LeaveHousehold;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\MemberRole;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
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

        (new LeaveHousehold($households))->handle($memberId);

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

        (new LeaveHousehold($households))->handle($ownerId);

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

        (new LeaveHousehold($households))->handle($ownerId);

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

        (new LeaveHousehold(new InMemoryHouseholdRepository))->handle(new UserId(1));
    }
}
