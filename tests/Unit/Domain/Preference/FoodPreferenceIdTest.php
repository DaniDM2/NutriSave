<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Preference;

use App\Domain\Preference\Exceptions\InvalidFoodPreferenceId;
use App\Domain\Preference\ValueObjects\FoodPreferenceId;
use PHPUnit\Framework\TestCase;

class FoodPreferenceIdTest extends TestCase
{
    public function test_it_accepts_a_positive_integer(): void
    {
        $id = new FoodPreferenceId(1);

        $this->assertSame(1, $id->value);
    }

    public function test_it_rejects_zero(): void
    {
        $this->expectException(InvalidFoodPreferenceId::class);

        new FoodPreferenceId(0);
    }

    public function test_it_rejects_a_negative_integer(): void
    {
        $this->expectException(InvalidFoodPreferenceId::class);

        new FoodPreferenceId(-1);
    }
}
