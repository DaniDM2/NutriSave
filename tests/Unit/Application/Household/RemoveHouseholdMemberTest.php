<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Household;

use App\Application\Household\RemoveHouseholdMember;
use App\Domain\Household\Exceptions\CannotRemoveHouseholdOwner;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\Exceptions\NotHouseholdOwner;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryHouseholdRepository;

class RemoveHouseholdMemberTest extends TestCase
{
    public function test_it_removes_a_member_when_the_actor_is_owner(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );

        (new RemoveHouseholdMember($households))->handle($ownerId, $memberId);

        $household = $households->findByUserId($ownerId);

        $this->assertNotNull($household);
        $this->assertFalse($household->hasMember($memberId));
        $this->assertTrue($household->isOwner($ownerId));
        $this->assertNull($households->findByUserId($memberId));
    }

    public function test_it_rejects_when_the_actor_is_not_the_owner(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $otherId = new UserId(3);
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)
                ->addMember($memberId)
                ->addMember($otherId),
        );

        $this->expectException(NotHouseholdOwner::class);

        (new RemoveHouseholdMember($households))->handle($memberId, $otherId);
    }

    public function test_it_rejects_removing_the_owner(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $memberId = new UserId(2);
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );

        $this->expectException(CannotRemoveHouseholdOwner::class);

        (new RemoveHouseholdMember($households))->handle($ownerId, $ownerId);
    }

    public function test_it_rejects_removing_a_non_member(): void
    {
        $households = new InMemoryHouseholdRepository;
        $ownerId = new UserId(1);
        $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $this->expectException(NotHouseholdMember::class);

        (new RemoveHouseholdMember($households))->handle($ownerId, new UserId(99));
    }

    public function test_it_rejects_when_the_actor_has_no_household(): void
    {
        $this->expectException(NotHouseholdOwner::class);

        (new RemoveHouseholdMember(new InMemoryHouseholdRepository))->handle(
            new UserId(1),
            new UserId(2),
        );
    }
}
