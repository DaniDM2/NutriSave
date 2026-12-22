<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Profile\ActivityLevel;
use App\Domain\Profile\Goal;
use App\Domain\Profile\Sex;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Profile\ValueObjects\EnergyTargets;
use App\Domain\Profile\ValueObjects\SportName;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;

final readonly class MemberDietInput
{
    /**
     * @param  list<FoodExclude>  $excludes
     * @param  list<SportName>  $sports
     */
    public function __construct(
        public UserId $userId,
        public Goal $goal,
        public Weight $weight,
        public DateTimeImmutable $recordedAt,
        public EnergyTargets $targets,
        public array $excludes,
        public ?BodySnapshotId $snapshotId = null,
        public ?Sex $sex = null,
        public ?int $age = null,
        public ?int $heightCm = null,
        public ?ActivityLevel $activityLevel = null,
        public array $sports = [],
        public ?float $bmi = null,
        public ?float $bodyFat = null,
        public ?float $muscle = null,
        public ?float $water = null,
        public ?Weight $previousWeight = null,
        public ?DateTimeImmutable $previousRecordedAt = null,
        public ?float $previousBodyFat = null,
        public ?float $previousMuscle = null,
        public ?float $previousWater = null,
        public ?string $analysisSummary = null,
        public ?string $analysisRecommendation = null,
    ) {}
}
