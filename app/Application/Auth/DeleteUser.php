<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Household\LeaveHousehold;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\Contracts\UserRemover;
use App\Domain\Shared\Exceptions\CannotDeleteHouseholdOwner;
use App\Domain\Shared\Exceptions\UserNotFound;

final readonly class DeleteUser
{
    public function __construct(
        private UserDirectory $users,
        private UserRemover $remover,
        private HouseholdRepository $households,
        private LeaveHousehold $leaveHousehold,
    ) {}

    public function handle(string $email): void
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            throw new UserNotFound;
        }

        $household = $this->households->findByUserId($user->id);

        if ($household !== null && $household->isOwner($user->id) && count($household->members) > 1) {
            throw new CannotDeleteHouseholdOwner;
        }

        if ($household !== null) {
            $this->leaveHousehold->handle($user->id);
        }

        $this->remover->delete($user->id);
    }
}
