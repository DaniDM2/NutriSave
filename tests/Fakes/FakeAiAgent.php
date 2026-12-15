<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\ValueObjects\AiMessage;

final class FakeAiAgent implements AiAgent
{
    public int $interpretImagesCalls = 0;

    /** @var list<AiModelPreference> */
    public array $interpretImagesPreferences = [];

    public function __construct(
        private readonly bool $configured = true,
        private readonly ?object $structuredOutput = null,
        private readonly bool $failPrimary = false,
    ) {}

    public function chat(string $prompt): AiMessage
    {
        $this->ensureConfigured();

        return new AiMessage('Respuesta a: '.$prompt);
    }

    public function structured(string $prompt, string $outputClass): object
    {
        $this->ensureConfigured();

        return $this->structuredOutput ?? new $outputClass;
    }

    public function interpretImages(
        string $prompt,
        array $images,
        string $outputClass,
        AiModelPreference $model = AiModelPreference::Primary,
    ): object {
        $this->ensureConfigured();
        $this->interpretImagesCalls++;
        $this->interpretImagesPreferences[] = $model;

        if ($this->failPrimary && $model === AiModelPreference::Primary) {
            throw new AiStructuredOutputFailed;
        }

        return $this->structuredOutput ?? new $outputClass;
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    private function ensureConfigured(): void
    {
        if (! $this->configured) {
            throw new AiProviderNotConfigured;
        }
    }
}
