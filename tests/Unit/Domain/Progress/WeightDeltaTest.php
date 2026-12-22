<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Progress;

use App\Domain\Progress\Exceptions\InvalidWeightDelta;
use App\Domain\Progress\ValueObjects\WeightDelta;
use PHPUnit\Framework\TestCase;

class WeightDeltaTest extends TestCase
{
    public function test_it_accepts_a_negative_delta_and_rounds_to_two_decimals(): void
    {
        $delta = new WeightDelta(-1.256);

        $this->assertSame(-1.26, $delta->kilograms);
    }

    public function test_it_accepts_zero(): void
    {
        $delta = new WeightDelta(0.0);

        $this->assertSame(0.0, $delta->kilograms);
    }

    public function test_it_accepts_the_magnitude_bounds(): void
    {
        $this->assertSame(-380.0, (new WeightDelta(-380.0))->kilograms);
        $this->assertSame(380.0, (new WeightDelta(380.0))->kilograms);
    }

    public function test_it_rejects_a_delta_below_the_minimum(): void
    {
        $this->expectException(InvalidWeightDelta::class);

        new WeightDelta(-380.01);
    }

    public function test_it_rejects_a_delta_above_the_maximum(): void
    {
        $this->expectException(InvalidWeightDelta::class);

        new WeightDelta(380.01);
    }
}
