<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Preference;

use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ValueObjects\FoodInclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use PHPUnit\Framework\TestCase;

class FoodIncludeTest extends TestCase
{
    public function test_it_creates_an_include_without_a_persisted_id(): void
    {
        $include = FoodInclude::create(new HouseholdId(3), new FoodName('Tomate'));

        $this->assertNull($include->id);
        $this->assertSame(3, $include->householdId->value);
        $this->assertSame('Tomate', $include->name->value);
    }

    public function test_it_assigns_a_persisted_id(): void
    {
        $include = FoodInclude::create(new HouseholdId(3), new FoodName('Tomate'));

        $persisted = $include->withId(new FoodPreferenceId(9));

        $this->assertNull($include->id);
        $this->assertSame(9, $persisted->id?->value);
        $this->assertSame(3, $persisted->householdId->value);
        $this->assertSame('Tomate', $persisted->name->value);
    }
}
