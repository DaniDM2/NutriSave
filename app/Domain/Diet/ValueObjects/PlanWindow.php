<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDuration;
use App\Domain\Diet\Exceptions\InvalidWeekdays;
use App\Domain\Diet\Weekday;

final readonly class PlanWindow
{
    /**
     * @param  list<Weekday>  $weekdays
     */
    public function __construct(
        public int $durationDays,
        public array $weekdays,
    ) {
        if ($durationDays < 1 || $durationDays > 28) {
            throw new InvalidDuration;
        }

        if ($weekdays === []) {
            throw new InvalidWeekdays;
        }

        $seen = [];

        foreach ($weekdays as $weekday) {
            if (! $weekday instanceof Weekday || isset($seen[$weekday->value])) {
                throw new InvalidWeekdays;
            }

            $seen[$weekday->value] = true;
        }
    }

    /**
     * @return list<PlanDay>
     */
    public function days(): array
    {
        $selected = [];

        foreach ($this->weekdays as $weekday) {
            $selected[$weekday->value] = true;
        }

        $cycle = [
            Weekday::Monday,
            Weekday::Tuesday,
            Weekday::Wednesday,
            Weekday::Thursday,
            Weekday::Friday,
            Weekday::Saturday,
            Weekday::Sunday,
        ];
        $days = [];

        for ($offset = 0; $offset < $this->durationDays; $offset++) {
            $weekday = $cycle[$offset % 7];

            if (! isset($selected[$weekday->value])) {
                continue;
            }

            $name = self::name($weekday);
            $label = $this->durationDays <= 7
                ? $name
                : 'Semana '.(intdiv($offset, 7) + 1).' · '.$name;
            $days[] = new PlanDay($offset, $label, $weekday);
        }

        if ($days === []) {
            throw new InvalidWeekdays;
        }

        return $days;
    }

    private static function name(Weekday $weekday): string
    {
        return match ($weekday) {
            Weekday::Monday => 'Lunes',
            Weekday::Tuesday => 'Martes',
            Weekday::Wednesday => 'Miércoles',
            Weekday::Thursday => 'Jueves',
            Weekday::Friday => 'Viernes',
            Weekday::Saturday => 'Sábado',
            Weekday::Sunday => 'Domingo',
        };
    }
}
