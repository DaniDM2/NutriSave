<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\ValueObjects\DietPlanId;
use DateTimeImmutable;

final readonly class LatestDietPlanView
{
    public function __construct(
        public DietPlanId $id,
        public ?DateTimeImmutable $generatedAt,
        public bool $downloadable,
        public DietPlanTable $table,
    ) {}
}
