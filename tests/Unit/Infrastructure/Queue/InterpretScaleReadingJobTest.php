<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Queue;

use App\Application\Profile\InterpretScaleReading;
use App\Application\Profile\ScaleReading;
use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\PendingScaleReadingStatus;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\InterpretScaleReadingJob;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;
use Tests\Fakes\InMemoryBodySnapshotRepository;
use Tests\Fakes\InMemoryPendingScaleReadingStore;

class InterpretScaleReadingJobTest extends TestCase
{
    public function test_it_stores_a_ready_reading_and_does_not_persist_a_snapshot(): void
    {
        $expected = new ScaleReading;
        $expected->weightKg = 80.0;
        $expected->bodyFat = 18.5;
        $expected->muscle = 42.0;
        $expected->water = 55.1;
        $agent = new FakeAiAgent(structuredOutput: $expected);
        $snapshots = new InMemoryBodySnapshotRepository;
        $store = new InMemoryPendingScaleReadingStore;
        $userId = new UserId(1);

        $job = new InterpretScaleReadingJob(1, [
            ['path' => '/tmp/scale.jpg', 'mimeType' => 'image/jpeg'],
        ]);
        $job->handle(new InterpretScaleReading($agent), $store);

        $this->assertSame(1, $agent->interpretImagesCalls);
        $this->assertNull($snapshots->findLatestByUserId($userId));

        $pending = $store->find($userId);
        $this->assertNotNull($pending);
        $this->assertSame(PendingScaleReadingStatus::Ready, $pending->status);
        $this->assertSame(80.0, $pending->weightKg);
        $this->assertSame(18.5, $pending->bodyFat);
        $this->assertSame(42.0, $pending->muscle);
        $this->assertSame(55.1, $pending->water);
        $this->assertSame([AiModelPreference::Primary], $agent->interpretImagesPreferences);
        $this->assertSame(3, $job->tries);
        $this->assertSame([15, 30], $job->backoff);
    }

    public function test_it_requests_the_fallback_model_when_asked(): void
    {
        $agent = new FakeAiAgent(structuredOutput: new ScaleReading);
        $store = new InMemoryPendingScaleReadingStore;

        $job = new InterpretScaleReadingJob(1, [
            ['path' => '/tmp/scale.jpg', 'mimeType' => 'image/jpeg'],
        ], useFallbackModel: true);
        $job->handle(new InterpretScaleReading($agent), $store);

        $this->assertSame([AiModelPreference::Fallback], $agent->interpretImagesPreferences);
        $this->assertSame(PendingScaleReadingStatus::Ready, $store->find(new UserId(1))?->status);
    }

    public function test_it_stores_failed_when_the_provider_is_not_configured(): void
    {
        $store = new InMemoryPendingScaleReadingStore;
        $job = new InterpretScaleReadingJob(1, [
            ['path' => '/tmp/scale.jpg', 'mimeType' => 'image/jpeg'],
        ]);

        try {
            $job->handle(new InterpretScaleReading(new FakeAiAgent(configured: false)), $store);
            $this->fail('Expected AiProviderNotConfigured.');
        } catch (AiProviderNotConfigured) {
            $pending = $store->find(new UserId(1));
            $this->assertNotNull($pending);
            $this->assertSame(PendingScaleReadingStatus::Failed, $pending->status);
        }
    }

    public function test_it_deletes_the_photos_after_a_ready_reading(): void
    {
        $path = $this->temporaryPhoto();
        $job = new InterpretScaleReadingJob(1, [
            ['path' => $path, 'mimeType' => 'image/jpeg'],
        ]);

        $job->handle(
            new InterpretScaleReading(new FakeAiAgent(structuredOutput: new ScaleReading)),
            new InMemoryPendingScaleReadingStore,
        );

        $this->assertFileDoesNotExist($path);
    }

    public function test_it_leaves_the_reading_open_when_gemini_fails_once(): void
    {
        $path = $this->temporaryPhoto();
        $store = new InMemoryPendingScaleReadingStore;
        $agent = new FakeAiAgent(failPrimary: true);
        $job = new InterpretScaleReadingJob(1, [
            ['path' => $path, 'mimeType' => 'image/jpeg'],
        ]);

        try {
            $job->handle(new InterpretScaleReading($agent), $store);
            $this->fail('Expected AiStructuredOutputFailed.');
        } catch (AiStructuredOutputFailed) {
            $this->assertNull($store->find(new UserId(1)));
            $this->assertFileExists($path);
            $this->assertSame(1, $agent->interpretImagesCalls);
        }

        $agent = new FakeAiAgent(structuredOutput: new ScaleReading);
        $job->handle(new InterpretScaleReading($agent), $store);

        $this->assertSame(PendingScaleReadingStatus::Ready, $store->find(new UserId(1))?->status);
        $this->assertFileDoesNotExist($path);
    }

    public function test_it_keeps_the_photos_when_the_primary_model_fails(): void
    {
        $path = $this->temporaryPhoto();
        $job = new InterpretScaleReadingJob(1, [
            ['path' => $path, 'mimeType' => 'image/jpeg'],
        ]);

        try {
            $job->handle(
                new InterpretScaleReading(new FakeAiAgent(configured: false)),
                new InMemoryPendingScaleReadingStore,
            );
            $this->fail('Expected AiProviderNotConfigured.');
        } catch (AiProviderNotConfigured) {
            $this->assertFileExists($path);
        }

        unlink($path);
    }

    public function test_it_deletes_the_photos_when_the_fallback_model_fails(): void
    {
        $path = $this->temporaryPhoto();
        $job = new InterpretScaleReadingJob(1, [
            ['path' => $path, 'mimeType' => 'image/jpeg'],
        ], useFallbackModel: true);

        $store = new InMemoryPendingScaleReadingStore;

        try {
            $job->handle(
                new InterpretScaleReading(new FakeAiAgent(configured: false)),
                $store,
            );
            $this->fail('Expected AiProviderNotConfigured.');
        } catch (AiProviderNotConfigured) {
            $this->assertFileDoesNotExist($path);
            $this->assertSame(PendingScaleReadingStatus::Failed, $store->find(new UserId(1))?->status);
        }
    }

    public function test_it_keeps_fallback_photos_until_gemini_attempts_are_exhausted(): void
    {
        $path = $this->temporaryPhoto();
        $store = new InMemoryPendingScaleReadingStore;
        $agent = new FakeAiAgent;
        $agent->failImageTimes = 1;
        $job = new InterpretScaleReadingJob(1, [
            ['path' => $path, 'mimeType' => 'image/jpeg'],
        ], useFallbackModel: true);

        try {
            $job->handle(new InterpretScaleReading($agent), $store);
            $this->fail('Expected AiStructuredOutputFailed.');
        } catch (AiStructuredOutputFailed) {
            $this->assertFileExists($path);
            $this->assertNull($store->find(new UserId(1)));
        }

        $this->failJob($job, $store);

        $this->assertFileDoesNotExist($path);
        $this->assertSame(PendingScaleReadingStatus::Failed, $store->find(new UserId(1))?->status);
    }

    private function failJob(InterpretScaleReadingJob $job, InMemoryPendingScaleReadingStore $store): void
    {
        $container = new Container;
        $container->instance(PendingScaleReadingStore::class, $store);
        $previous = Container::getInstance();
        Container::setInstance($container);

        try {
            $job->failed(new AiStructuredOutputFailed);
        } finally {
            Container::setInstance($previous);
        }
    }

    private function temporaryPhoto(): string
    {
        $path = sys_get_temp_dir().'/nutrisave-scale-'.uniqid('', true).'.jpg';
        file_put_contents($path, 'photo');

        return $path;
    }
}
