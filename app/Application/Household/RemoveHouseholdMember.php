<?php

declare(strict_types=1);

namespace App\Application\Household;

use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Household\Exceptions\CannotRemoveHouseholdOwner;
use App\Domain\Household\Exceptions\NotHouseholdMember;
use App\Domain\Household\Exceptions\NotHouseholdOwner;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class RemoveHouseholdMember
{
    public function __construct(
        private HouseholdRepository $households,
    ) {}

    public function handle(UserId $actorId, UserId $targetId): void
    {
        $household = $this->households->findByUserId($actorId);

        if ($household === null || $household->id === null || ! $household->isOwner($actorId)) {
            throw new NotHouseholdOwner;
        }

        if (! $household->hasMember($targetId)) {
            throw new NotHouseholdMember;
        }

        if ($household->isOwner($targetId)) {
            throw new CannotRemoveHouseholdOwner;
        }

        $this->households->save($household->removeMember($targetId));
    }
}
