<?php

declare(strict_types=1);

namespace App\Domain\Preference\ValueObjects;

use App\Domain\Household\ValueObjects\HouseholdId;

final readonly class FoodInclude
{
    public function __construct(
        public HouseholdId $householdId,
        public FoodName $name,
        public ?FoodPreferenceId $id = null,
    ) {}

    public static function create(HouseholdId $householdId, FoodName $name): self
    {
        return new self($householdId, $name);
    }

    public function withId(FoodPreferenceId $id): self
    {
        return new self($this->householdId, $this->name, $id);
    }
}
