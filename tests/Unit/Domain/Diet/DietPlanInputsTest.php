<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\ValueObjects\DietPlanInputs;
use App\Domain\Diet\ValueObjects\MemberDietInput;
use App\Domain\Diet\ValueObjects\PlanWindow;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\HouseholdId;
use App\Domain\Preference\ExclusionReason;
use App\Domain\Preference\ValueObjects\FoodExclude;
use App\Domain\Preference\ValueObjects\FoodName;
use App\Domain\Profile\ActivityLevel;
use App\Domain\Profile\Goal;
use App\Domain\Profile\Sex;
use App\Domain\Profile\SnapshotCadence;
use App\Domain\Profile\ValueObjects\BirthDate;
use App\Domain\Profile\ValueObjects\EnergyTargets;
use App\Domain\Profile\ValueObjects\Height;
use App\Domain\Profile\ValueObjects\Profile;
use App\Domain\Profile\ValueObjects\Weight;
use App\Domain\Shared\ValueObjects\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class DietPlanInputsTest extends TestCase
{
    public function test_it_returns_the_same_hash_when_member_order_changes(): void
    {
        $first = $this->inputs([
            $this->member(1, Goal::Lose, 80.0),
            $this->member(2, Goal::Maintain, 70.0),
        ]);
        $second = $this->inputs([
            $this->member(2, Goal::Maintain, 70.0),
            $this->member(1, Goal::Lose, 80.0),
        ]);

        $this->assertSame($first->hash()->value, $second->hash()->value);
    }

    public function test_it_changes_the_hash_when_the_goal_or_the_weight_changes(): void
    {
        $baseline = $this->inputs([$this->member(1, Goal::Lose, 80.0)])->hash()->value;

        $this->assertNotSame(
            $baseline,
            $this->inputs([$this->member(1, Goal::Gain, 80.0)])->hash()->value,
        );
        $this->assertNotSame(
            $baseline,
            $this->inputs([$this->member(1, Goal::Lose, 81.0)])->hash()->value,
        );
    }

    public function test_it_keeps_the_hash_when_only_the_progress_analysis_changes(): void
    {
        $baseline = $this->inputs([$this->member(1, Goal::Lose, 80.0)])->hash()->value;
        $withAnalysis = $this->inputs([
            $this->member(1, Goal::Lose, 80.0, 'Bajaste de peso.', 'Mantén las proteínas.'),
        ])->hash()->value;

        $this->assertSame($baseline, $withAnalysis);
    }

    public function test_it_changes_the_hash_when_an_include_changes(): void
    {
        $without = $this->inputs([$this->member(1, Goal::Lose, 80.0)])->hash()->value;
        $with = $this->inputs(
            [$this->member(1, Goal::Lose, 80.0)],
            [new FoodName('Avena')],
        )->hash()->value;

        $this->assertNotSame($without, $with);
    }

    /**
     * @param  list<MemberDietInput>  $members
     * @param  list<FoodName>  $includes
     */
    private function inputs(array $members, array $includes = []): DietPlanInputs
    {
        return new DietPlanInputs(
            new PlanWindow(7, [Weekday::Monday]),
            $includes,
            $members,
        );
    }

    private function member(
        int $userId,
        Goal $goal,
        float $kilograms,
        ?string $analysisSummary = null,
        ?string $analysisRecommendation = null,
    ): MemberDietInput {
        $id = new UserId($userId);
        $weight = new Weight($kilograms);
        $profile = Profile::create(
            $id,
            Sex::Male,
            new BirthDate(new DateTimeImmutable('1996-11-21')),
            new Height(180),
            ActivityLevel::Moderate,
            [],
            $goal,
            SnapshotCadence::Biweekly,
        );

        return new MemberDietInput(
            $id,
            $goal,
            $weight,
            new DateTimeImmutable('2026-11-20 10:00:00'),
            EnergyTargets::for($profile, $weight, new DateTimeImmutable('2026-11-24 10:00:00')),
            [
                FoodExclude::create(
                    new HouseholdId(1),
                    $id,
                    new FoodName('Leche'),
                    ExclusionReason::Allergy,
                ),
            ],
            analysisSummary: $analysisSummary,
            analysisRecommendation: $analysisRecommendation,
        );
    }
}
