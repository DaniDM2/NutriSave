<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\ValueObjects\AiMessage;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\MemberPortion;

final class FakeAiAgent implements AiAgent
{
    public int $interpretImagesCalls = 0;

    /** @var list<AiModelPreference> */
    public array $interpretImagesPreferences = [];

    public int $composeDietPlanCalls = 0;

    public int $failComposeTimes = 0;

    public int $failImageTimes = 0;

    public ?string $lastDietPrompt = null;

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

    public function composeDietPlan(string $prompt): DietMenu
    {
        $this->ensureConfigured();
        $this->composeDietPlanCalls++;
        $this->lastDietPrompt = $prompt;

        if ($this->failComposeTimes > 0) {
            $this->failComposeTimes--;

            throw new AiStructuredOutputFailed;
        }

        if ($this->structuredOutput instanceof DietMenu) {
            return $this->structuredOutput;
        }

        return new DietMenu([
            new DietDay(0, 'Lunes', [
                new DietMeal(DietMeal::BREAKFAST, [
                    new DietFood('Avena', [
                        new MemberPortion(1, 40),
                    ]),
                ]),
            ]),
        ]);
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

        if ($this->failImageTimes > 0) {
            $this->failImageTimes--;

            throw new AiStructuredOutputFailed;
        }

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
