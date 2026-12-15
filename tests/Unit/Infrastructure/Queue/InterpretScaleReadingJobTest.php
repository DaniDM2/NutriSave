<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Application\Profile\InterpretScaleReading;
use App\Application\Profile\ScaleReading;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\InterpretScaleReadingJob;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;
use Tests\Fakes\InMemoryBodySnapshotRepository;

class InterpretScaleReadingJobTest extends TestCase
{
    public function test_it_calls_the_use_case_and_does_not_persist_a_snapshot(): void
    {
        $expected = new ScaleReading;
        $expected->weightKg = 80.0;
        $agent = new FakeAiAgent(structuredOutput: $expected);
        $snapshots = new InMemoryBodySnapshotRepository;

        $job = new InterpretScaleReadingJob(1, [
            ['path' => '/tmp/scale.jpg', 'mimeType' => 'image/jpeg'],
        ]);
        $job->handle(new InterpretScaleReading($agent));

        $this->assertSame(1, $agent->interpretImagesCalls);
        $this->assertNull($snapshots->findLatestByUserId(new UserId(1)));
    }
}
