<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\Exceptions\InvalidGrams;
use App\Domain\Diet\ValueObjects\Grams;
use PHPUnit\Framework\TestCase;

class GramsTest extends TestCase
{
    public function test_it_accepts_one_gram(): void
    {
        $grams = new Grams(1);

        $this->assertSame(1, $grams->value);
    }

    public function test_it_rejects_zero(): void
    {
        $this->expectException(InvalidGrams::class);

        new Grams(0);
    }

    public function test_it_rejects_a_negative_amount(): void
    {
        $this->expectException(InvalidGrams::class);

        new Grams(-5);
    }
}
