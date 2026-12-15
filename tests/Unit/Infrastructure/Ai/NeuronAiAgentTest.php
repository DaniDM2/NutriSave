<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\Exceptions\InvalidAiImage;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Infrastructure\Ai\Neuron\NutritionAssistantAgent;
use App\Infrastructure\Ai\Neuron\ScaleReadingAgent;
use App\Infrastructure\Ai\NeuronAiAgent;
use NeuronAI\Chat\Enums\SourceType;
use NeuronAI\Chat\Messages\AssistantMessage;
use NeuronAI\Chat\Messages\ContentBlocks\ImageContent;
use NeuronAI\Testing\FakeAIProvider;
use NeuronAI\Testing\RequestRecord;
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

    public function test_it_returns_structured_output_from_images(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        [$adapter, $provider] = $this->adapterAndProvider(
            new AssistantMessage('{"label":"chicken","grams":150}'),
        );
        $path = $this->pngFixture();
        $bytes = file_get_contents($path);
        $this->assertIsString($bytes);

        $output = $adapter->interpretImages(
            'Read the scale.',
            [new AiImage($path, 'image/png')],
            SampleStructuredOutput::class,
        );

        $this->assertInstanceOf(SampleStructuredOutput::class, $output);
        $this->assertSame('chicken', $output->label);
        $this->assertSame(150, $output->grams);

        $provider->assertSent(function (RequestRecord $record) use ($bytes): bool {
            $image = $record->messages[0]->getImage();

            return $record->method === 'structured'
                && $image instanceof ImageContent
                && $image->sourceType === SourceType::BASE64
                && $image->mediaType === 'image/png'
                && $image->content === base64_encode($bytes);
        });
    }

    public function test_it_rejects_images_when_the_provider_is_not_configured(): void
    {
        config(['neuron.provider.default' => null]);

        $this->expectException(AiProviderNotConfigured::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"label":"chicken","grams":150}'),
        )->interpretImages(
            'Read the scale.',
            [new AiImage($this->pngFixture(), 'image/png')],
            SampleStructuredOutput::class,
        );
    }

    public function test_it_maps_a_neuron_vision_failure_to_a_domain_exception(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(AiStructuredOutputFailed::class);

        $this->adapterWithResponses(
            new AssistantMessage('not-json'),
            new AssistantMessage('still-not-json'),
        )->interpretImages(
            'Read the scale.',
            [new AiImage($this->pngFixture(), 'image/png')],
            SampleStructuredOutput::class,
        );
    }

    public function test_it_rejects_an_unreadable_image_path(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(InvalidAiImage::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"label":"chicken","grams":150}'),
        )->interpretImages(
            'Read the scale.',
            [new AiImage('/tmp/nutrisave-missing-'.uniqid('', true).'.png', 'image/png')],
            SampleStructuredOutput::class,
        );
    }

    public function test_it_rejects_an_empty_image_list(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(InvalidAiImage::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"label":"chicken","grams":150}'),
        )->interpretImages('Read the scale.', [], SampleStructuredOutput::class);
    }

    /**
     * @return array{0: NeuronAiAgent, 1: FakeAIProvider}
     */
    private function adapterAndProvider(AssistantMessage ...$responses): array
    {
        $provider = new FakeAIProvider(...$responses);
        $agent = new NutritionAssistantAgent;
        $agent->setAiProvider($provider);
        $scaleAgent = new ScaleReadingAgent;
        $scaleAgent->setAiProvider($provider);

        return [new NeuronAiAgent($agent, $scaleAgent), $provider];
    }

    private function adapterWithResponses(AssistantMessage ...$responses): NeuronAiAgent
    {
        return $this->adapterAndProvider(...$responses)[0];
    }

    private function pngFixture(): string
    {
        $path = sys_get_temp_dir().'/nutrisave-scale-'.uniqid('', true).'.png';
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
            true,
        );
        $this->assertNotFalse($bytes);
        file_put_contents($path, $bytes);

        return $path;
    }
}
