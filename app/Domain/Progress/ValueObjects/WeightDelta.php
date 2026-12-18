<?php

declare(strict_types=1);

namespace App\Domain\Progress\ValueObjects;

use App\Domain\Progress\Exceptions\InvalidWeightDelta;

final readonly class WeightDelta
{
    public float $kilograms;

    public function __construct(float $kilograms)
    {
        $rounded = round($kilograms, 2);

        if ($rounded < -380.0 || $rounded > 380.0) {
            throw new InvalidWeightDelta;
        }

        $this->kilograms = $rounded;
    }
}
