<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Weekday;

final readonly class PlanDay
{
    public function __construct(
        public int $index,
        public string $label,
        public Weekday $weekday,
    ) {}
}
