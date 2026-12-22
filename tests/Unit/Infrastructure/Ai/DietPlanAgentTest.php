<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Infrastructure\Ai\Neuron\DietPlanAgent;
use PHPUnit\Framework\TestCase;

class DietPlanAgentTest extends TestCase
{
    public function test_it_forbids_allergies_shopping_lists_and_budgets(): void
    {
        $instructions = (new DietPlanAgent)->instructions();

        $this->assertStringContainsString('alergia', $instructions);
        $this->assertStringContainsString('disgusto', $instructions);
        $this->assertStringContainsString('lista de la compra', $instructions);
        $this->assertStringContainsString('presupuesto', $instructions);
        $this->assertStringContainsString('breakfast', $instructions);
        $this->assertStringContainsString('lunch', $instructions);
        $this->assertStringContainsString('dinner', $instructions);
        $this->assertStringContainsString('snack', $instructions);
        $this->assertStringContainsString('userId', $instructions);
        $this->assertStringContainsString('grams', $instructions);
    }

    public function test_it_acts_as_a_professional_nutritionist_using_given_targets(): void
    {
        $instructions = (new DietPlanAgent)->instructions();

        $this->assertStringContainsString('nutricionista', $instructions);
        $this->assertStringContainsString('TDEE', $instructions);
        $this->assertStringContainsString('objetivo', $instructions);
    }
}
