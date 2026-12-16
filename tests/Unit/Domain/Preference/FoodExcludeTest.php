<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Preference;

use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

class FoodExcludeTest extends TestCase
{
    public function test_it_creates_an_exclude_without_a_persisted_id(): void
    {
        $exclude = FoodExclude::create(
            new HouseholdId(3),
            new UserId(4),
            new FoodName('Leche'),
            ExclusionReason::Allergy,
        );

        $this->assertNull($exclude->id);
        $this->assertSame(3, $exclude->householdId->value);
        $this->assertSame(4, $exclude->userId->value);
        $this->assertSame('Leche', $exclude->name->value);
        $this->assertSame(ExclusionReason::Allergy, $exclude->reason);
    }

    public function test_it_assigns_a_persisted_id(): void
    {
        $exclude = FoodExclude::create(
            new HouseholdId(3),
            new UserId(4),
            new FoodName('Leche'),
            ExclusionReason::Dislike,
        );

        $persisted = $exclude->withId(new FoodPreferenceId(9));

        $this->assertNull($exclude->id);
        $this->assertSame(9, $persisted->id?->value);
        $this->assertSame(3, $persisted->householdId->value);
        $this->assertSame(4, $persisted->userId->value);
        $this->assertSame('Leche', $persisted->name->value);
        $this->assertSame(ExclusionReason::Dislike, $persisted->reason);
    }
}
