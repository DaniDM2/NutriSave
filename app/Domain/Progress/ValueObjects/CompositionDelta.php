<?php

declare(strict_types=1);

namespace App\Domain\Progress\ValueObjects;

use App\Domain\Progress\Exceptions\InvalidCompositionDelta;

final readonly class CompositionDelta
{
    public float $value;

    public function __construct(float $value)
    {
        $rounded = round($value, 1);

        if ($rounded < -100.0 || $rounded > 100.0) {
            throw new InvalidCompositionDelta;
        }

        $this->value = $rounded;
    }
}
