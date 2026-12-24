<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\InterpretScaleReadingJob;
use App\Infrastructure\Queue\LaravelScaleReadingInterpretationQueue;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class LaravelScaleReadingInterpretationQueueTest extends TestCase
{
    public function test_it_dispatches_interpret_scale_reading_job(): void
    {
        Bus::fake();

        (new LaravelScaleReadingInterpretationQueue)->enqueue(
            new UserId(4),
            [new AiImage('/tmp/scale.jpg', 'image/jpeg')],
        );

        Bus::assertDispatched(InterpretScaleReadingJob::class, function (InterpretScaleReadingJob $job): bool {
            return $job->userId === 4
                && $job->images === [
                    ['path' => '/tmp/scale.jpg', 'mimeType' => 'image/jpeg'],
                ];
        });
    }
}
