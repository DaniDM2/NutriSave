<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\ValueObjects\AiMessage;

final class FakeAiAgent implements AiAgent
{
    public function __construct(
        private readonly bool $configured = true,
        private readonly ?object $structuredOutput = null,
    ) {}

    public function chat(string $prompt): AiMessage
    {
        return new AiMessage('Respuesta a: '.$prompt);
    }

    public function structured(string $prompt, string $outputClass): object
    {
        return $this->structuredOutput ?? new $outputClass;
    }

    public function interpretImages(string $prompt, array $images, string $outputClass): object
    {
        return $this->structured($prompt, $outputClass);
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }
}
