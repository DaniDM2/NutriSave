<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\CanRegisterNewUser;
use App\Domain\Shared\Contracts\RegistrationLimit;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryUserDirectory;

class CanRegisterNewUserTest extends TestCase
{
    public function test_it_allows_registration_when_the_limit_is_zero(): void
    {
        $users = new InMemoryUserDirectory;
        $users->add(new UserRecord(new UserId(1), 'Ada', 'ada@example.com'));

        $canRegister = new CanRegisterNewUser($users, $this->limit(0));

        $this->assertTrue($canRegister->handle());
    }

    public function test_it_allows_registration_when_there_is_room_under_the_limit(): void
    {
        $users = new InMemoryUserDirectory;
        $users->add(new UserRecord(new UserId(1), 'Ada', 'ada@example.com'));

        $canRegister = new CanRegisterNewUser($users, $this->limit(2));

        $this->assertTrue($canRegister->handle());
    }

    public function test_it_blocks_registration_when_the_user_count_reaches_the_limit(): void
    {
        $users = new InMemoryUserDirectory;
        $users->add(new UserRecord(new UserId(1), 'Ada', 'ada@example.com'));
        $users->add(new UserRecord(new UserId(2), 'Bob', 'bob@example.com'));

        $canRegister = new CanRegisterNewUser($users, $this->limit(2));

        $this->assertFalse($canRegister->handle());
    }

    private function limit(int $maxUsers): RegistrationLimit
    {
        return new class($maxUsers) implements RegistrationLimit
        {
            public function __construct(private readonly int $maxUsers) {}

            public function maxUsers(): int
            {
                return $this->maxUsers;
            }
        };
    }
}
