<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Weekday;
use App\Domain\Preference\ValueObjects\FoodName;
use DateTimeZone;

final readonly class DietPlanInputs
{
    /**
     * @param  list<FoodName>  $includes
     * @param  list<MemberDietInput>  $members
     */
    public function __construct(
        public PlanWindow $window,
        public array $includes,
        public array $members,
    ) {}

    public function hash(): InputHash
    {
        return new InputHash(hash('sha256', $this->canonical()));
    }

    /**
     * @return list<PlanDay>
     */
    public function days(): array
    {
        return $this->window->days();
    }

    public function canonical(): string
    {
        $weekdays = array_map(
            fn (Weekday $weekday): string => $weekday->value,
            $this->window->weekdays,
        );
        sort($weekdays);

        $includes = array_map(
            fn (FoodName $name): string => mb_strtolower($name->value),
            $this->includes,
        );
        sort($includes);

        $members = $this->members;
        usort(
            $members,
            fn (MemberDietInput $left, MemberDietInput $right): int => $left->userId->value <=> $right->userId->value,
        );

        $rows = [];

        foreach ($members as $member) {
            $excludes = [];

            foreach ($member->excludes as $exclude) {
                $excludes[] = [
                    'name' => mb_strtolower($exclude->name->value),
                    'reason' => $exclude->reason->value,
                ];
            }

            usort(
                $excludes,
                fn (array $left, array $right): int => [$left['name'], $left['reason']] <=> [$right['name'], $right['reason']],
            );

            $rows[] = [
                'userId' => $member->userId->value,
                'goal' => $member->goal->value,
                'snapshot' => [
                    'weightKg' => number_format($member->weight->kilograms, 2, '.', ''),
                    'recordedAt' => $member->recordedAt
                        ->setTimezone(new DateTimeZone('UTC'))
                        ->format('Y-m-d\TH:i:s\Z'),
                ],
                'tdee' => [
                    'bmr' => $member->targets->bmrKcal,
                    'tdee' => $member->targets->tdeeKcal,
                    'target' => $member->targets->targetKcal,
                    'protein' => $member->targets->proteinGrams,
                    'fat' => $member->targets->fatGrams,
                    'carbs' => $member->targets->carbohydrateGrams,
                ],
                'excludes' => $excludes,
            ];
        }

        return json_encode([
            'durationDays' => $this->window->durationDays,
            'weekdays' => $weekdays,
            'includes' => $includes,
            'members' => $rows,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
