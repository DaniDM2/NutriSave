<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\InvalidDuration;
use App\Domain\Diet\Exceptions\InvalidMenuJson;
use App\Domain\Diet\Exceptions\InvalidPdfPath;
use App\Domain\Diet\Exceptions\InvalidWeekdays;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Diet\ValueObjects\InputHash;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\HouseholdId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class DietPlanTest extends TestCase
{
    public function test_it_accepts_a_pending_plan_without_menu_or_servings(): void
    {
        $plan = $this->plan();

        $this->assertNull($plan->id);
        $this->assertSame(DietPlanStatus::Pending, $plan->status);
        $this->assertNull($plan->menuJson);
        $this->assertNull($plan->pdfPath);
        $this->assertSame([], $plan->servings);
        $this->assertSame(7, $plan->durationDays);
        $this->assertNull($plan->generatedAt);
    }

    public function test_it_accepts_the_duration_bounds(): void
    {
        $this->assertSame(1, $this->plan(durationDays: 1)->durationDays);
        $this->assertSame(28, $this->plan(durationDays: 28)->durationDays);
    }

    public function test_it_rejects_a_duration_below_one(): void
    {
        $this->expectException(InvalidDuration::class);

        $this->plan(durationDays: 0);
    }

    public function test_it_rejects_a_duration_above_twenty_eight(): void
    {
        $this->expectException(InvalidDuration::class);

        $this->plan(durationDays: 29);
    }

    public function test_it_rejects_an_empty_weekday_list(): void
    {
        $this->expectException(InvalidWeekdays::class);

        $this->plan(weekdays: []);
    }

    public function test_it_rejects_a_repeated_weekday(): void
    {
        $this->expectException(InvalidWeekdays::class);

        $this->plan(weekdays: [Weekday::Monday, Weekday::Monday]);
    }

    public function test_it_rejects_a_blank_menu(): void
    {
        $this->expectException(InvalidMenuJson::class);

        $this->plan(menuJson: '   ');
    }

    public function test_it_rejects_a_blank_pdf_path(): void
    {
        $this->expectException(InvalidPdfPath::class);

        $this->plan(pdfPath: '  ');
    }

    public function test_it_copies_the_plan_when_postgres_assigns_an_id(): void
    {
        $plan = $this->plan()->withId(new DietPlanId(4));

        $this->assertSame(4, $plan->id?->value);
        $this->assertSame(DietPlanStatus::Pending, $plan->status);
    }

    public function test_it_keeps_generated_at_when_postgres_assigns_an_id(): void
    {
        $generatedAt = new DateTimeImmutable('2026-12-16 10:00:00');

        $plan = $this->plan(generatedAt: $generatedAt)->withId(new DietPlanId(4));

        $this->assertSame(4, $plan->id?->value);
        $this->assertEquals($generatedAt, $plan->generatedAt);
    }

    public function test_it_is_not_within_duration_without_generated_at(): void
    {
        $this->assertFalse($this->plan()->isWithinDuration(
            new DateTimeImmutable('2026-12-16 10:00:00'),
        ));
    }

    public function test_it_is_within_duration_before_the_days_elapse(): void
    {
        $plan = $this->plan(generatedAt: new DateTimeImmutable('2026-12-16 10:00:00'));

        $this->assertTrue($plan->isWithinDuration(
            new DateTimeImmutable('2026-12-23 09:59:59'),
        ));
    }

    public function test_it_is_not_within_duration_when_the_days_elapse(): void
    {
        $plan = $this->plan(generatedAt: new DateTimeImmutable('2026-12-16 10:00:00'));

        $this->assertFalse($plan->isWithinDuration(
            new DateTimeImmutable('2026-12-23 10:00:00'),
        ));
    }

    public function test_it_uses_the_plan_duration_in_days(): void
    {
        $plan = $this->plan(
            durationDays: 14,
            generatedAt: new DateTimeImmutable('2026-12-16 10:00:00'),
        );

        $this->assertTrue($plan->isWithinDuration(
            new DateTimeImmutable('2026-12-30 09:59:59'),
        ));
        $this->assertFalse($plan->isWithinDuration(
            new DateTimeImmutable('2026-12-30 10:00:00'),
        ));
    }

    /**
     * @param  list<Weekday>  $weekdays
     */
    private function plan(
        int $durationDays = 7,
        array $weekdays = [Weekday::Monday, Weekday::Friday],
        ?string $menuJson = null,
        ?string $pdfPath = null,
        ?DateTimeImmutable $generatedAt = null,
    ): DietPlan {
        return new DietPlan(
            new HouseholdId(1),
            new InputHash(str_repeat('a', 64)),
            $durationDays,
            $weekdays,
            DietPlanStatus::Pending,
            $menuJson,
            $pdfPath,
            [],
            generatedAt: $generatedAt,
        );
    }
}
