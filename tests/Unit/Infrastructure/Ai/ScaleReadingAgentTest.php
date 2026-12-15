<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Infrastructure\Ai\Neuron\ScaleReadingAgent;
use PHPUnit\Framework\TestCase;

class ScaleReadingAgentTest extends TestCase
{
    public function test_it_tells_the_model_to_ignore_bmi_kcal_and_bone_mass(): void
    {
        $instructions = (new ScaleReadingAgent)->instructions();

        $this->assertStringContainsString('IMC', $instructions);
        $this->assertStringContainsString('kcal', $instructions);
        $this->assertStringContainsString('ósea', $instructions);
        $this->assertStringContainsString('null', $instructions);
        $this->assertStringContainsString('weightKg', $instructions);
        $this->assertStringContainsString('bodyFat', $instructions);
        $this->assertStringContainsString('muscle', $instructions);
        $this->assertStringContainsString('water', $instructions);
        $this->assertStringContainsString('no redondees', $instructions);
        $this->assertStringContainsString('ondas', $instructions);
        $this->assertStringContainsString('persona', $instructions);
        $this->assertStringContainsString('no inventes', $instructions);
    }
}
