<?php

declare(strict_types=1);

namespace App\Domain\Preference\ValueObjects;

use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class FoodExclude
{
    public function __construct(
        public HouseholdId $householdId,
        public UserId $userId,
        public FoodName $name,
        public ExclusionReason $reason,
        public ?FoodPreferenceId $id = null,
    ) {}

    public static function create(
        HouseholdId $householdId,
        UserId $userId,
        FoodName $name,
        ExclusionReason $reason,
    ): self {
        return new self($householdId, $userId, $name, $reason);
    }

    public function withId(FoodPreferenceId $id): self
    {
        return new self(
            $this->householdId,
            $this->userId,
            $this->name,
            $this->reason,
            $id,
        );
    }
}
