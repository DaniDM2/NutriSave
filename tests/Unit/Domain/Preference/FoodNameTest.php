<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Preference;

use App\Domain\Preference\Exceptions\InvalidFoodName;
use App\Domain\Preference\ValueObjects\FoodName;
use PHPUnit\Framework\TestCase;

class FoodNameTest extends TestCase
{
    public function test_it_accepts_a_trimmed_name(): void
    {
        $name = new FoodName('  Tomate  ');

        $this->assertSame('Tomate', $name->value);
    }

    public function test_it_rejects_an_empty_string(): void
    {
        $this->expectException(InvalidFoodName::class);

        new FoodName('');
    }

    public function test_it_rejects_whitespace_only(): void
    {
        $this->expectException(InvalidFoodName::class);

        new FoodName('   ');
    }

    public function test_it_rejects_a_name_longer_than_80_characters(): void
    {
        $this->expectException(InvalidFoodName::class);

        new FoodName(str_repeat('a', 81));
    }

    public function test_it_accepts_a_name_of_80_characters(): void
    {
        $raw = str_repeat('á', 80);

        $name = new FoodName($raw);

        $this->assertSame($raw, $name->value);
    }
}
