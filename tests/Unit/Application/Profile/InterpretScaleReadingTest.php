<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Profile;

use App\Application\Profile\InterpretScaleReading;
use App\Application\Profile\ScaleReading;
use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\ValueObjects\AiImage;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAiAgent;

class InterpretScaleReadingTest extends TestCase
{
    public function test_it_returns_a_complete_scale_reading(): void
    {
        $expected = new ScaleReading;
        $expected->weightKg = 80.5;
        $expected->bodyFat = 18.5;
        $expected->muscle = 42.0;
        $expected->water = 55.1;

        $reading = (new InterpretScaleReading(new FakeAiAgent(structuredOutput: $expected)))
            ->handle([new AiImage('/tmp/scale.jpg', 'image/jpeg')]);

        $this->assertSame(80.5, $reading->weightKg);
        $this->assertSame(18.5, $reading->bodyFat);
        $this->assertSame(42.0, $reading->muscle);
        $this->assertSame(55.1, $reading->water);
    }

    public function test_it_returns_nulls_when_the_display_is_unreadable(): void
    {
        $reading = (new InterpretScaleReading(new FakeAiAgent(structuredOutput: new ScaleReading)))
            ->handle([new AiImage('/tmp/scale.jpg', 'image/jpeg')]);

        $this->assertNull($reading->weightKg);
        $this->assertNull($reading->bodyFat);
        $this->assertNull($reading->muscle);
        $this->assertNull($reading->water);
    }

    public function test_it_propagates_when_the_provider_is_not_configured(): void
    {
        $this->expectException(AiProviderNotConfigured::class);

        (new InterpretScaleReading(new FakeAiAgent(configured: false)))
            ->handle([new AiImage('/tmp/scale.jpg', 'image/jpeg')]);
    }

    public function test_it_forwards_the_fallback_model_preference(): void
    {
        $agent = new FakeAiAgent(structuredOutput: new ScaleReading);

        (new InterpretScaleReading($agent))->handle(
            [new AiImage('/tmp/scale.jpg', 'image/jpeg')],
            AiModelPreference::Fallback,
        );

        $this->assertSame([AiModelPreference::Fallback], $agent->interpretImagesPreferences);
    }
}
