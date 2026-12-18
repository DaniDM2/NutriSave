<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Progress;

use App\Domain\Progress\Exceptions\InvalidCompositionDelta;
use App\Domain\Progress\ValueObjects\CompositionDelta;
use PHPUnit\Framework\TestCase;

class CompositionDeltaTest extends TestCase
{
    public function test_it_accepts_a_negative_delta_and_rounds_to_one_decimal(): void
    {
        $delta = new CompositionDelta(-1.26);

        $this->assertSame(-1.3, $delta->value);
    }

    public function test_it_accepts_zero(): void
    {
        $delta = new CompositionDelta(0.0);

        $this->assertSame(0.0, $delta->value);
    }

    public function test_it_accepts_the_bounds(): void
    {
        $this->assertSame(-100.0, (new CompositionDelta(-100.0))->value);
        $this->assertSame(100.0, (new CompositionDelta(100.0))->value);
    }

    public function test_it_rejects_a_delta_below_minus_one_hundred(): void
    {
        $this->expectException(InvalidCompositionDelta::class);

        new CompositionDelta(-100.1);
    }

    public function test_it_rejects_a_delta_above_one_hundred(): void
    {
        $this->expectException(InvalidCompositionDelta::class);

        new CompositionDelta(100.1);
    }
}
