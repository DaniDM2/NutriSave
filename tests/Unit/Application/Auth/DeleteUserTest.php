<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\DeleteUser;
use App\Application\Household\LeaveHousehold;
use App\Domain\Household\ValueObjects\Household;
use App\Domain\Household\ValueObjects\HouseholdName;
use App\Domain\Shared\Contracts\UserRemover;
use App\Domain\Shared\Exceptions\CannotDeleteHouseholdOwner;
use App\Domain\Shared\Exceptions\UserNotFound;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanPdfStore;
use Tests\Fakes\InMemoryDietPlanRepository;
use Tests\Fakes\InMemoryHouseholdRepository;
use Tests\Fakes\InMemoryUserDirectory;

class DeleteUserTest extends TestCase
{
    public function test_it_deletes_a_user_without_a_household(): void
    {
        [$delete, $users, $remover] = $this->setupWithUser();

        $delete->handle('ada@example.com');

        $this->assertSame([1], $remover->deletedIds);
        $this->assertSame(1, $users->count());
    }

    public function test_it_removes_a_member_from_the_household_before_deleting(): void
    {
        $users = new InMemoryUserDirectory;
        $households = new InMemoryHouseholdRepository;
        $remover = $this->remover();
        $ownerId = new UserId(1);
        $memberId = new UserId(2);

        $users->add(new UserRecord($ownerId, 'Ada', 'ada@example.com'));
        $users->add(new UserRecord($memberId, 'Bob', 'bob@example.com'));
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );

        $this->deleteUser($users, $households, $remover)->handle('bob@example.com');

        $this->assertSame([2], $remover->deletedIds);
        $household = $households->findByUserId($ownerId);
        $this->assertNotNull($household);
        $this->assertFalse($household->hasMember($memberId));
        $this->assertTrue($household->isOwner($ownerId));
    }

    public function test_it_dissolves_the_household_when_deleting_the_sole_owner(): void
    {
        $users = new InMemoryUserDirectory;
        $households = new InMemoryHouseholdRepository;
        $remover = $this->remover();
        $ownerId = new UserId(1);

        $users->add(new UserRecord($ownerId, 'Ada', 'ada@example.com'));
        $saved = $households->save(Household::create(new HouseholdName('Casa Ada'), $ownerId));

        $this->deleteUser($users, $households, $remover)->handle('ada@example.com');

        $this->assertSame([1], $remover->deletedIds);
        $this->assertNotNull($saved->id);
        $this->assertNull($households->findById($saved->id));
    }

    public function test_it_refuses_to_delete_an_owner_while_the_household_has_other_members(): void
    {
        $users = new InMemoryUserDirectory;
        $households = new InMemoryHouseholdRepository;
        $remover = $this->remover();
        $ownerId = new UserId(1);
        $memberId = new UserId(2);

        $users->add(new UserRecord($ownerId, 'Ada', 'ada@example.com'));
        $users->add(new UserRecord($memberId, 'Bob', 'bob@example.com'));
        $households->save(
            Household::create(new HouseholdName('Casa Ada'), $ownerId)->addMember($memberId),
        );

        try {
            $this->deleteUser($users, $households, $remover)->handle('ada@example.com');
            $this->fail('Expected CannotDeleteHouseholdOwner');
        } catch (CannotDeleteHouseholdOwner) {
        }

        $this->assertSame([], $remover->deletedIds);
        $household = $households->findByUserId($ownerId);
        $this->assertNotNull($household);
        $this->assertTrue($household->hasMember($memberId));
    }

    public function test_it_rejects_an_unknown_email(): void
    {
        [$delete] = $this->setupWithUser();

        $this->expectException(UserNotFound::class);

        $delete->handle('missing@example.com');
    }

    /**
     * @return array{0: DeleteUser, 1: InMemoryUserDirectory, 2: object{deletedIds: list<int>}}
     */
    private function setupWithUser(): array
    {
        $users = new InMemoryUserDirectory;
        $households = new InMemoryHouseholdRepository;
        $remover = $this->remover();
        $users->add(new UserRecord(new UserId(1), 'Ada', 'ada@example.com'));

        return [$this->deleteUser($users, $households, $remover), $users, $remover];
    }

    private function deleteUser(
        InMemoryUserDirectory $users,
        InMemoryHouseholdRepository $households,
        UserRemover $remover,
    ): DeleteUser {
        return new DeleteUser(
            $users,
            $remover,
            $households,
            new LeaveHousehold($households, new InMemoryDietPlanRepository, new InMemoryDietPlanPdfStore),
        );
    }

    private function remover(): UserRemover
    {
        return new class implements UserRemover
        {
            /** @var list<int> */
            public array $deletedIds = [];

            public function delete(UserId $id): void
            {
                $this->deletedIds[] = $id->value;
            }
        };
    }
}
