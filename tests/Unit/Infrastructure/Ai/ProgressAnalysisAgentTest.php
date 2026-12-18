<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Infrastructure\Ai\Neuron\ProgressAnalysisAgent;
use PHPUnit\Framework\TestCase;

class ProgressAnalysisAgentTest extends TestCase
{
    public function test_it_acts_as_a_professional_nutritionist_using_given_deltas(): void
    {
        $instructions = (new ProgressAnalysisAgent)->instructions();

        $this->assertStringContainsString('nutricionista', $instructions);
        $this->assertStringContainsString('TDEE', $instructions);
        $this->assertStringContainsString('deltas', $instructions);
        $this->assertStringContainsString('summary', $instructions);
        $this->assertStringContainsString('recommendation', $instructions);
        $this->assertStringContainsString('recalcul', $instructions);
    }
}
