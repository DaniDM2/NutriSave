<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Diet\GenerateDietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class GenerateDietPlanJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $dietPlanId,
    ) {}

    public function handle(GenerateDietPlan $generate): void
    {
        $generate->handle(new DietPlanId($this->dietPlanId));
    }
}
