<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Infrastructure\Queue\GenerateDietPlanJob;
use App\Infrastructure\Queue\LaravelDietPlanGenerationQueue;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class LaravelDietPlanGenerationQueueTest extends TestCase
{
    public function test_it_dispatches_generate_diet_plan_job(): void
    {
        Bus::fake();

        (new LaravelDietPlanGenerationQueue)->enqueue(new DietPlanId(7));

        Bus::assertDispatched(GenerateDietPlanJob::class, function (GenerateDietPlanJob $job): bool {
            return $job->dietPlanId === 7;
        });
    }
}
