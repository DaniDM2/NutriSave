<?php

declare(strict_types=1);

namespace App\Application\Plan;

final readonly class PlanWindowReadinessView
{
    /**
     * @param  list<PlanWindowMemberView>  $members
     */
    public function __construct(
        public array $members,
    ) {}
}
