<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\Exceptions\InvalidDuration;
use App\Domain\Diet\Exceptions\InvalidWeekdays;
use App\Domain\Diet\ValueObjects\PlanWindow;
use App\Domain\Diet\Weekday;
use PHPUnit\Framework\TestCase;

class PlanWindowTest extends TestCase
{
    public function test_it_keeps_selected_weekdays_inside_a_week(): void
    {
        $days = (new PlanWindow(7, [
            Weekday::Monday,
            Weekday::Tuesday,
            Weekday::Wednesday,
            Weekday::Thursday,
            Weekday::Friday,
        ]))->days();

        $this->assertSame([0, 1, 2, 3, 4], array_map(fn ($day) => $day->index, $days));
        $this->assertSame(
            ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes'],
            array_map(fn ($day) => $day->label, $days),
        );
    }

    public function test_it_prefixes_the_week_when_the_window_is_longer_than_seven_days(): void
    {
        $days = (new PlanWindow(14, [Weekday::Monday, Weekday::Friday]))->days();

        $this->assertSame([0, 4, 7, 11], array_map(fn ($day) => $day->index, $days));
        $this->assertSame('Semana 1 · Lunes', $days[0]->label);
        $this->assertSame('Semana 1 · Viernes', $days[1]->label);
        $this->assertSame('Semana 2 · Lunes', $days[2]->label);
        $this->assertSame('Semana 2 · Viernes', $days[3]->label);
    }

    public function test_it_skips_weekdays_that_fall_outside_a_short_window(): void
    {
        $days = (new PlanWindow(3, [Weekday::Monday, Weekday::Wednesday, Weekday::Friday]))->days();

        $this->assertSame([0, 2], array_map(fn ($day) => $day->index, $days));
        $this->assertSame(['Lunes', 'Miércoles'], array_map(fn ($day) => $day->label, $days));
    }

    public function test_it_rejects_a_window_with_no_meal_days(): void
    {
        $this->expectException(InvalidWeekdays::class);

        (new PlanWindow(1, [Weekday::Friday]))->days();
    }

    public function test_it_rejects_a_duration_outside_one_to_twenty_eight(): void
    {
        $this->expectException(InvalidDuration::class);

        new PlanWindow(0, [Weekday::Monday]);
    }

    public function test_it_rejects_a_repeated_weekday(): void
    {
        $this->expectException(InvalidWeekdays::class);

        new PlanWindow(7, [Weekday::Monday, Weekday::Monday]);
    }
}
