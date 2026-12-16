<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidInputHash;

final readonly class InputHash
{
    public function __construct(
        public string $value,
    ) {
        if (preg_match('/\A[0-9a-f]{64}\z/', $value) !== 1) {
            throw new InvalidInputHash;
        }
    }
}
