<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\Exceptions\InvalidDuration;
use App\Domain\Diet\Exceptions\InvalidMenuJson;
use App\Domain\Diet\Exceptions\InvalidPdfPath;
use App\Domain\Diet\Exceptions\InvalidWeekdays;
use App\Domain\Diet\Weekday;
use App\Domain\Household\ValueObjects\HouseholdId;
use DateTimeImmutable;

final readonly class DietPlan
{
    /**
     * @param  list<Weekday>  $weekdays
     * @param  list<DietPlanServing>  $servings
     */
    public function __construct(
        public HouseholdId $householdId,
        public InputHash $inputHash,
        public int $durationDays,
        public array $weekdays,
        public DietPlanStatus $status,
        public ?string $menuJson,
        public ?string $pdfPath,
        public array $servings,
        public ?DietPlanId $id = null,
        public ?DateTimeImmutable $generatedAt = null,
    ) {
        if ($durationDays < 1 || $durationDays > 28) {
            throw new InvalidDuration;
        }

        $this->assertWeekdays($weekdays);

        if ($menuJson !== null && trim($menuJson) === '') {
            throw new InvalidMenuJson;
        }

        if ($pdfPath !== null && trim($pdfPath) === '') {
            throw new InvalidPdfPath;
        }
    }

    public function withId(DietPlanId $id): self
    {
        return new self(
            $this->householdId,
            $this->inputHash,
            $this->durationDays,
            $this->weekdays,
            $this->status,
            $this->menuJson,
            $this->pdfPath,
            $this->servings,
            $id,
            $this->generatedAt,
        );
    }

    public function withGeneratedAt(DateTimeImmutable $generatedAt): self
    {
        return new self(
            $this->householdId,
            $this->inputHash,
            $this->durationDays,
            $this->weekdays,
            $this->status,
            $this->menuJson,
            $this->pdfPath,
            $this->servings,
            $this->id,
            $generatedAt,
        );
    }

    public function isWithinDuration(DateTimeImmutable $now): bool
    {
        if ($this->generatedAt === null) {
            return false;
        }

        return $this->generatedAt->modify('+'.$this->durationDays.' days') > $now;
    }

    /**
     * @param  list<Weekday>  $weekdays
     */
    private function assertWeekdays(array $weekdays): void
    {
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
}
