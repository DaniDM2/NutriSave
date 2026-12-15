<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\Exceptions\InvalidAiImage;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Ai\ValueObjects\AiMessage;
use App\Infrastructure\Ai\Neuron\NutritionAssistantAgent;
use App\Infrastructure\Ai\Neuron\ScaleReadingAgent;
use NeuronAI\Chat\Enums\SourceType;
use NeuronAI\Chat\Messages\ContentBlocks\ImageContent;
use NeuronAI\Chat\Messages\ContentBlocks\TextContent;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Exceptions\NeuronException;

final class NeuronAiAgent implements AiAgent
{
    public function __construct(
        private readonly NutritionAssistantAgent $agent,
        private readonly ScaleReadingAgent $scaleAgent,
    ) {}

    public function isConfigured(): bool
    {
        $provider = config('neuron.provider.default');

        return is_string($provider) && $provider !== '';
    }

    public function chat(string $prompt): AiMessage
    {
        $this->ensureConfigured();

        $state = $this->boundAgent('chat_')->chat(new UserMessage($prompt));
        $content = $state->getMessage()?->getContent() ?? '';

        return new AiMessage($content);
    }

    public function structured(string $prompt, string $outputClass): object
    {
        $this->ensureConfigured();

        try {
            return $this->boundAgent('structured_')->structured(new UserMessage($prompt), $outputClass);
        } catch (NeuronException $exception) {
            throw new AiStructuredOutputFailed($exception->getMessage(), previous: $exception);
        }
    }

    public function interpretImages(string $prompt, array $images, string $outputClass): object
    {
        $this->ensureConfigured();

        if ($images === []) {
            throw new InvalidAiImage;
        }

        $blocks = [new TextContent($prompt)];

        foreach ($images as $image) {
            $blocks[] = $this->toImageContent($image);
        }

        try {
            return $this->scaleAgent->for(uniqid('vision_', true))->structured(new UserMessage($blocks), $outputClass);
        } catch (NeuronException $exception) {
            throw new AiStructuredOutputFailed($exception->getMessage(), previous: $exception);
        }
    }

    private function toImageContent(AiImage $image): ImageContent
    {
        $bytes = @file_get_contents($image->path);

        if ($bytes === false) {
            throw new InvalidAiImage;
        }

        return new ImageContent(
            base64_encode($bytes),
            SourceType::BASE64,
            $image->mimeType,
        );
    }

    private function boundAgent(string $prefix): NutritionAssistantAgent
    {
        return $this->agent->for(uniqid($prefix, true));
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new AiProviderNotConfigured(
                'Configura NEURON_AI_PROVIDER y la API key del proveedor en el archivo .env.'
            );
        }
    }
}
