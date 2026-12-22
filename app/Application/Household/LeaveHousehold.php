<?php

declare(strict_types=1);

namespace App\Application\Household;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class LeaveHousehold
{
    public function __construct(
        private HouseholdRepository $households,
    ) {}

    public function handle(UserId $actorId): void
    {
        $household = $this->households->findByUserId($actorId);

        if ($household === null || $household->id === null) {
            throw new NotHouseholdMember;
        }

        if ($household->isOwner($actorId) && count($household->members) === 1) {
            $this->households->delete($household->id);

            return;
        }

        $this->households->save($household->removeMember($actorId));
    }
}
