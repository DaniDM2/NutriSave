<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidGrams;

final readonly class Grams
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw new InvalidGrams;
        }
    }
}
