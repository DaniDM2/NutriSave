<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Profile\Goal;
use App\Domain\Profile\ValueObjects\EnergyTargets;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;

final readonly class MemberDietInput
{
    /**
     * @param  list<FoodExclude>  $excludes
     */
    public function __construct(
        public UserId $userId,
        public Goal $goal,
        public Weight $weight,
        public DateTimeImmutable $recordedAt,
        public EnergyTargets $targets,
        public array $excludes,
    ) {}
}
