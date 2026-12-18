<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Application\Profile\ScaleReading;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\Exceptions\InvalidAiImage;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Infrastructure\Ai\Neuron\DietPlanAgent;
use App\Infrastructure\Ai\Neuron\NutritionAssistantAgent;
use App\Infrastructure\Ai\Neuron\ProgressAnalysisAgent;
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

    public function test_it_maps_scale_metrics_and_ignores_bmi_profile_and_bone(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        [$adapter, $provider] = $this->adapterAndProvider(
            new AssistantMessage('{"metrics":[{"kind":"user_profile","value":1},{"kind":"weight_kg","value":81.8},{"kind":"bmi","value":26.1},{"kind":"bone","value":11.5}]}'),
        );
        $path = $this->pngFixture();
        $bytes = file_get_contents($path);
        $this->assertIsString($bytes);

        $output = $adapter->interpretImages(
            'Read the scale.',
            [new AiImage($path, 'image/png')],
            ScaleReading::class,
        );

        $this->assertInstanceOf(ScaleReading::class, $output);
        $this->assertSame(81.8, $output->weightKg);
        $this->assertNull($output->bodyFat);
        $this->assertNull($output->muscle);
        $this->assertNull($output->water);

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
            new AssistantMessage('{"metrics":[{"kind":"weight_kg","value":80}]}'),
        )->interpretImages(
            'Read the scale.',
            [new AiImage($this->pngFixture(), 'image/png')],
            ScaleReading::class,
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
            ScaleReading::class,
        );
    }

    public function test_it_rejects_an_unreadable_image_path(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(InvalidAiImage::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"metrics":[{"kind":"weight_kg","value":80}]}'),
        )->interpretImages(
            'Read the scale.',
            [new AiImage('/tmp/nutrisave-missing-'.uniqid('', true).'.png', 'image/png')],
            ScaleReading::class,
        );
    }

    public function test_it_rejects_an_empty_image_list(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(InvalidAiImage::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"metrics":[{"kind":"weight_kg","value":80}]}'),
        )->interpretImages('Read the scale.', [], ScaleReading::class);
    }

    public function test_it_returns_a_diet_menu_with_grams_per_member(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $json = json_encode([
            'days' => [[
                'index' => 0,
                'label' => 'Lunes',
                'meals' => [[
                    'meal' => 'breakfast',
                    'foods' => [[
                        'name' => 'Avena',
                        'portions' => [
                            ['userId' => 1, 'grams' => 60],
                            ['userId' => 2, 'grams' => 40],
                        ],
                    ]],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        [$adapter, $provider] = $this->adapterAndProvider(new AssistantMessage($json));

        $menu = $adapter->composeDietPlan('Menú del hogar.');

        $this->assertSame('Lunes', $menu->days[0]->label);
        $this->assertSame('breakfast', $menu->days[0]->meals[0]->meal);
        $this->assertSame('Avena', $menu->days[0]->meals[0]->foods[0]->name->value);
        $portions = $menu->days[0]->meals[0]->foods[0]->portions;
        $this->assertSame(1, $portions[0]->userId->value);
        $this->assertSame(60, $portions[0]->grams);
        $this->assertSame(2, $portions[1]->userId->value);
        $this->assertSame(40, $portions[1]->grams);

        $provider->assertSent(function (RequestRecord $record): bool {
            return $record->method === 'structured'
                && str_contains((string) $record->messages[0]->getContent(), 'Menú del hogar.');
        });
    }

    public function test_it_rejects_a_diet_menu_with_an_unknown_meal(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $json = json_encode([
            'days' => [[
                'index' => 0,
                'label' => 'Lunes',
                'meals' => [[
                    'meal' => 'brunch',
                    'foods' => [[
                        'name' => 'Avena',
                        'portions' => [
                            ['userId' => 1, 'grams' => 60],
                        ],
                    ]],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        $this->expectException(InvalidDietMenu::class);

        $this->adapterWithResponses(new AssistantMessage($json))->composeDietPlan('Menú del hogar.');
    }

    public function test_it_rejects_a_diet_plan_when_the_provider_is_not_configured(): void
    {
        config(['neuron.provider.default' => null]);

        $this->expectException(AiProviderNotConfigured::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"days":[]}'),
        )->composeDietPlan('Menú del hogar.');
    }

    public function test_it_maps_a_neuron_diet_failure_to_a_domain_exception(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(AiStructuredOutputFailed::class);

        $this->adapterWithResponses(
            new AssistantMessage('not-json'),
            new AssistantMessage('still-not-json'),
        )->composeDietPlan('Menú del hogar.');
    }

    public function test_it_returns_a_progress_narrative(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        [$adapter, $provider] = $this->adapterAndProvider(
            new AssistantMessage('{"summary":"Bajaste de peso.","recommendation":"Sigue así."}'),
        );

        $narrative = $adapter->composeProgressAnalysis('PesoActual: 80');

        $this->assertSame('Bajaste de peso.', $narrative->summary);
        $this->assertSame('Sigue así.', $narrative->recommendation);

        $provider->assertSent(function (RequestRecord $record): bool {
            return $record->method === 'structured'
                && str_contains((string) $record->messages[0]->getContent(), 'PesoActual: 80');
        });
    }

    public function test_it_rejects_a_blank_progress_narrative(): void
    {
        config(['neuron.provider.default' => 'gemini']);

        $this->expectException(AiStructuredOutputFailed::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"summary":"  ","recommendation":"Sigue así."}'),
        )->composeProgressAnalysis('PesoActual: 80');
    }

    public function test_it_rejects_progress_analysis_when_the_provider_is_not_configured(): void
    {
        config(['neuron.provider.default' => null]);

        $this->expectException(AiProviderNotConfigured::class);

        $this->adapterWithResponses(
            new AssistantMessage('{"summary":"Peso estable.","recommendation":"Mantén el plan."}'),
        )->composeProgressAnalysis('PesoActual: 80');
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
        $dietAgent = new DietPlanAgent;
        $dietAgent->setAiProvider($provider);
        $progressAgent = new ProgressAnalysisAgent;
        $progressAgent->setAiProvider($provider);

        return [new NeuronAiAgent($agent, $scaleAgent, $dietAgent, $progressAgent), $provider];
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
