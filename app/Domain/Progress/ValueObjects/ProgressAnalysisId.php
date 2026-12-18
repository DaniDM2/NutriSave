<?php

declare(strict_types=1);

namespace App\Domain\Progress\ValueObjects;

use App\Domain\Progress\Exceptions\InvalidProgressAnalysisId;

final readonly class ProgressAnalysisId
{
    public function __construct(
        public int $value,
    ) {
        if ($value < 1) {
            throw new InvalidProgressAnalysisId;
        }
    }
}
