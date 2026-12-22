<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\Exceptions\InvalidInputHash;
use App\Domain\Diet\ValueObjects\InputHash;
use PHPUnit\Framework\TestCase;

class InputHashTest extends TestCase
{
    public function test_it_accepts_64_lowercase_hex_characters(): void
    {
        $value = str_repeat('ab', 32);

        $hash = new InputHash($value);

        $this->assertSame($value, $hash->value);
    }

    public function test_it_rejects_a_shorter_hash(): void
    {
        $this->expectException(InvalidInputHash::class);

        new InputHash(str_repeat('a', 63));
    }

    public function test_it_rejects_uppercase_hex(): void
    {
        $this->expectException(InvalidInputHash::class);

        new InputHash(str_repeat('A', 64));
    }

    public function test_it_rejects_a_non_hex_character(): void
    {
        $this->expectException(InvalidInputHash::class);

        new InputHash(str_repeat('g', 64));
    }
}
