<?php

declare(strict_types=1);

namespace App\Application\Diet;

use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlanId;

final readonly class DietPlanProgress
{
    public function __construct(
        public DietPlanId $id,
        public DietPlanStatus $status,
        public bool $downloadable,
    ) {}
}
