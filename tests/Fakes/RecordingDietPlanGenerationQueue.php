<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Diet\Contracts\DietPlanGenerationQueue;
use App\Domain\Diet\ValueObjects\DietPlanId;

final class RecordingDietPlanGenerationQueue implements DietPlanGenerationQueue
{
    /** @var list<DietPlanId> */
    public array $enqueued = [];

    public function enqueue(DietPlanId $planId): void
    {
        $this->enqueued[] = $planId;
    }
}
