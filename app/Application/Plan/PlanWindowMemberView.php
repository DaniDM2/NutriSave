<?php

declare(strict_types=1);

namespace App\Application\Plan;

use App\Domain\Shared\ValueObjects\UserId;

final readonly class PlanWindowMemberView
{
    public function __construct(
        public UserId $userId,
        public string $name,
        public MemberSnapshotReadiness $readiness,
    ) {}
}
