<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\NotifyIfRegistrationCapReached;
use App\Domain\Shared\Contracts\RegistrationCapNotifyRecipient;
use App\Domain\Shared\Contracts\RegistrationLimit;
use App\Domain\Shared\ValueObjects\UserId;
use App\Domain\Shared\ValueObjects\UserRecord;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryUserDirectory;
use Tests\Fakes\RecordingRegistrationCapNotifier;

class NotifyIfRegistrationCapReachedTest extends TestCase
{
    public function test_it_does_not_notify_when_the_limit_is_zero(): void
    {
        $users = $this->users(2);
        $notifier = new RecordingRegistrationCapNotifier;

        $this->notify($users, 0, 'owner@example.com', $notifier)->handle();

        $this->assertSame([], $notifier->sent);
    }

    public function test_it_does_not_notify_when_the_recipient_is_empty(): void
    {
        $users = $this->users(2);
        $notifier = new RecordingRegistrationCapNotifier;

        $this->notify($users, 2, null, $notifier)->handle();

        $this->assertSame([], $notifier->sent);
    }

    public function test_it_does_not_notify_when_there_is_still_room_under_the_limit(): void
    {
        $users = $this->users(1);
        $notifier = new RecordingRegistrationCapNotifier;

        $this->notify($users, 2, 'owner@example.com', $notifier)->handle();

        $this->assertSame([], $notifier->sent);
    }

    public function test_it_notifies_when_the_user_count_reaches_the_limit(): void
    {
        $users = $this->users(2);
        $notifier = new RecordingRegistrationCapNotifier;

        $this->notify($users, 2, 'owner@example.com', $notifier)->handle();

        $this->assertSame([
            ['email' => 'owner@example.com', 'maxUsers' => 2],
        ], $notifier->sent);
    }

    public function test_it_notifies_again_when_the_count_reaches_the_limit_after_a_free_slot(): void
    {
        $users = $this->users(2);
        $notifier = new RecordingRegistrationCapNotifier;
        $notify = $this->notify($users, 2, 'owner@example.com', $notifier);

        $notify->handle();

        $users->remove(new UserId(2));
        $notify->handle();

        $users->add(new UserRecord(new UserId(3), 'Carol', 'carol@example.com'));
        $notify->handle();

        $this->assertSame([
            ['email' => 'owner@example.com', 'maxUsers' => 2],
            ['email' => 'owner@example.com', 'maxUsers' => 2],
        ], $notifier->sent);
    }

    private function users(int $count): InMemoryUserDirectory
    {
        $users = new InMemoryUserDirectory;

        for ($id = 1; $id <= $count; $id++) {
            $users->add(new UserRecord(new UserId($id), "User {$id}", "user{$id}@example.com"));
        }

        return $users;
    }

    private function notify(
        InMemoryUserDirectory $users,
        int $maxUsers,
        ?string $recipient,
        RecordingRegistrationCapNotifier $notifier,
    ): NotifyIfRegistrationCapReached {
        return new NotifyIfRegistrationCapReached(
            $users,
            $this->limit($maxUsers),
            $this->recipient($recipient),
            $notifier,
        );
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

    private function recipient(?string $email): RegistrationCapNotifyRecipient
    {
        return new class($email) implements RegistrationCapNotifyRecipient
        {
            public function __construct(private readonly ?string $email) {}

            public function email(): ?string
            {
                return $this->email;
            }
        };
    }
}
