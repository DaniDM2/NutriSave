<?php

declare(strict_types=1);

namespace App\Domain\Ai\Contracts;

use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Ai\ValueObjects\AiMessage;
use App\Domain\Diet\ValueObjects\DietMenu;

interface AiAgent
{
    public function chat(string $prompt): AiMessage;

    /**
     * @template T of object
     *
     * @param  class-string<T>  $outputClass
     * @return T
     */
    public function structured(string $prompt, string $outputClass): object;

    public function composeDietPlan(string $prompt): DietMenu;

    /**
     * @template T of object
     *
     * @param  list<AiImage>  $images
     * @param  class-string<T>  $outputClass
     * @return T
     */
    public function interpretImages(
        string $prompt,
        array $images,
        string $outputClass,
        AiModelPreference $model = AiModelPreference::Primary,
    ): object;

    public function isConfigured(): bool;
}
