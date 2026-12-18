<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai;

use App\Application\Profile\ScaleReading;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\Exceptions\AiProviderNotConfigured;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\Exceptions\InvalidAiImage;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Ai\ValueObjects\AiMessage;
use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Diet\ValueObjects\DietDay;
use App\Domain\Diet\ValueObjects\DietFood;
use App\Domain\Diet\ValueObjects\DietMeal;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Diet\ValueObjects\MemberPortion;
use App\Domain\Progress\ValueObjects\ProgressNarrative;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Ai\Neuron\DietPlanAgent;
use App\Infrastructure\Ai\Neuron\Draft\DietPlanDayDraft;
use App\Infrastructure\Ai\Neuron\Draft\DietPlanDraft;
use App\Infrastructure\Ai\Neuron\Draft\DietPlanFoodDraft;
use App\Infrastructure\Ai\Neuron\Draft\DietPlanMealDraft;
use App\Infrastructure\Ai\Neuron\Draft\MemberPortionDraft;
use App\Infrastructure\Ai\Neuron\Draft\ProgressAnalysisDraft;
use App\Infrastructure\Ai\Neuron\Draft\ScaleMetricDraft;
use App\Infrastructure\Ai\Neuron\Draft\ScaleReadingDraft;
use App\Infrastructure\Ai\Neuron\NutritionAssistantAgent;
use App\Infrastructure\Ai\Neuron\ProgressAnalysisAgent;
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
        private readonly DietPlanAgent $dietAgent,
        private readonly ProgressAnalysisAgent $progressAgent,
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

    public function composeDietPlan(string $prompt): DietMenu
    {
        $this->ensureConfigured();

        try {
            $draft = $this->dietAgent
                ->for(uniqid('diet_', true))
                ->structured(new UserMessage($prompt), DietPlanDraft::class);
        } catch (NeuronException $exception) {
            throw new AiStructuredOutputFailed($exception->getMessage(), previous: $exception);
        }

        if (! $draft instanceof DietPlanDraft) {
            throw new AiStructuredOutputFailed;
        }

        return $this->toDietMenu($draft);
    }

    public function composeProgressAnalysis(string $prompt): ProgressNarrative
    {
        $this->ensureConfigured();

        try {
            $draft = $this->progressAgent
                ->for(uniqid('progress_', true))
                ->structured(new UserMessage($prompt), ProgressAnalysisDraft::class);
        } catch (NeuronException $exception) {
            throw new AiStructuredOutputFailed($exception->getMessage(), previous: $exception);
        }

        if (! $draft instanceof ProgressAnalysisDraft) {
            throw new AiStructuredOutputFailed;
        }

        try {
            return new ProgressNarrative($draft->summary, $draft->recommendation);
        } catch (DomainException $exception) {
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
            $draft = $this->scaleAgent
                ->for(uniqid('vision_', true))
                ->structured(new UserMessage($blocks), ScaleReadingDraft::class);
        } catch (NeuronException $exception) {
            throw new AiStructuredOutputFailed($exception->getMessage(), previous: $exception);
        }

        if (! $draft instanceof ScaleReadingDraft) {
            throw new AiStructuredOutputFailed;
        }

        if ($outputClass !== ScaleReading::class) {
            throw new AiStructuredOutputFailed;
        }

        return $this->toScaleReading($draft);
    }

    private function toScaleReading(ScaleReadingDraft $draft): ScaleReading
    {
        $reading = new ScaleReading;

        foreach ($draft->metrics as $metric) {
            if (! $metric instanceof ScaleMetricDraft) {
                continue;
            }

            $kind = strtolower(trim($metric->kind));

            match ($kind) {
                'weight_kg', 'weight', 'kg' => $reading->weightKg ??= $metric->value,
                'body_fat', 'bodyfat', 'fat', 'grasa' => $reading->bodyFat ??= $metric->value,
                'muscle', 'musculo', 'músculo' => $reading->muscle ??= $metric->value,
                'water', 'agua', 'tbw' => $reading->water ??= $metric->value,
                default => null,
            };
        }

        return $reading;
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

    private function toDietMenu(DietPlanDraft $draft): DietMenu
    {
        $days = [];

        foreach ($draft->days as $day) {
            if (! $day instanceof DietPlanDayDraft) {
                throw new InvalidDietMenu;
            }

            $meals = [];

            foreach ($day->meals as $meal) {
                if (! $meal instanceof DietPlanMealDraft) {
                    throw new InvalidDietMenu;
                }

                $foods = [];

                foreach ($meal->foods as $food) {
                    if (! $food instanceof DietPlanFoodDraft) {
                        throw new InvalidDietMenu;
                    }

                    $portions = [];

                    foreach ($food->portions as $portion) {
                        if (! $portion instanceof MemberPortionDraft) {
                            throw new InvalidDietMenu;
                        }

                        $portions[] = new MemberPortion($portion->userId, $portion->grams);
                    }

                    $foods[] = new DietFood($food->name, $portions);
                }

                $meals[] = new DietMeal($meal->meal, $foods);
            }

            $days[] = new DietDay($day->index, $day->label, $meals);
        }

        return new DietMenu($days);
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
