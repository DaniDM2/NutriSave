<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use App\Domain\Ai\Contracts\AiAgent;
use Tests\TestCase;

class AiAgentPortTest extends TestCase
{
    public function test_the_ai_port_exposes_only_product_capabilities(): void
    {
        $methods = get_class_methods(AiAgent::class);
        sort($methods);

        $this->assertSame([
            'composeDietPlan',
            'composeProgressAnalysis',
            'interpretImages',
            'isConfigured',
        ], $methods);
    }

    public function test_the_starter_chat_agent_is_gone(): void
    {
        $this->assertFileDoesNotExist(app_path('Infrastructure/Ai/Neuron/NutritionAssistantAgent.php'));
        $this->assertFileDoesNotExist(app_path('Domain/Ai/ValueObjects/AiMessage.php'));
    }
}
