<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Diet;

use App\Application\Diet\QueueDietPlanGeneration;
use App\Domain\Diet\ValueObjects\DietPlanId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\RecordingDietPlanGenerationQueue;

class QueueDietPlanGenerationTest extends TestCase
{
    public function test_it_enqueues_generation_for_the_plan(): void
    {
        $queue = new RecordingDietPlanGenerationQueue;
        $planId = new DietPlanId(7);

        (new QueueDietPlanGeneration($queue))->handle($planId);

        $this->assertSame([$planId], $queue->enqueued);
    }
}
