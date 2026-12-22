<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Infrastructure\Ai\Neuron\ScaleReadingAgent;
use PHPUnit\Framework\TestCase;

class ScaleReadingAgentTest extends TestCase
{
    public function test_it_asks_for_labeled_visible_metrics_only(): void
    {
        $instructions = (new ScaleReadingAgent)->instructions();

        $this->assertStringContainsString('metrics', $instructions);
        $this->assertStringContainsString('weight_kg', $instructions);
        $this->assertStringContainsString('body_fat', $instructions);
        $this->assertStringContainsString('muscle', $instructions);
        $this->assertStringContainsString('water', $instructions);
        $this->assertStringContainsString('bmi', $instructions);
        $this->assertStringContainsString('user_profile', $instructions);
        $this->assertStringContainsString('inventes', $instructions);
        $this->assertStringContainsString('ondas', $instructions);
        $this->assertStringContainsString('81.8', $instructions);
        $this->assertStringContainsString('bone', $instructions);
        $this->assertStringContainsString('11.5', $instructions);
        $this->assertStringContainsString('hueso', $instructions);
    }
}
