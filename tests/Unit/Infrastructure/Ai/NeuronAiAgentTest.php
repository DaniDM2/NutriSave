<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Infrastructure\Ai\Neuron\NutritionAssistantAgent;
use App\Infrastructure\Ai\NeuronAiAgent;
use NeuronAI\Chat\Messages\AssistantMessage;
use NeuronAI\Testing\FakeAIProvider;
use Tests\Fakes\SampleStructuredOutput;
use Tests\TestCase;

class NeuronAiAgentTest extends TestCase
{
    public function test_it_returns_a_chat_message(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $adapter = $this->adapterWithResponses(
            new AssistantMessage('Hola'),
        );

        $this->assertSame('Hola', $adapter->chat('Saluda')->content);
    }

    public function test_it_returns_structured_output_for_the_given_class(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $adapter = $this->adapterWithResponses(
            new AssistantMessage('{"label":"chicken","grams":150}'),
        );

        $output = $adapter->structured('Extract the food.', SampleStructuredOutput::class);

        $this->assertInstanceOf(SampleStructuredOutput::class, $output);
        $this->assertSame('chicken', $output->label);
        $this->assertSame(150, $output->grams);
    }

    public function test_it_rejects_structured_when_the_provider_is_not_configured(): void
    {
        config(['neuron.provider.default' => null]);

        $this->expectException(AiProviderNotConfigured::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"label":"chicken","grams":150}'),
        )->structured('Extract the food.', SampleStructuredOutput::class);
    }

    public function test_it_maps_a_neuron_failure_to_a_domain_exception(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(AiStructuredOutputFailed::class);

        $this->adapterWithResponses(
            new AssistantMessage('not-json'),
            new AssistantMessage('still-not-json'),
        )->structured('Extract the food.', SampleStructuredOutput::class);
    }

    private function adapterWithResponses(AssistantMessage ...$responses): NeuronAiAgent
    {
        $agent = new NutritionAssistantAgent;
        $agent->setAiProvider(new FakeAIProvider(...$responses));

        return new NeuronAiAgent($agent);
    }
}
