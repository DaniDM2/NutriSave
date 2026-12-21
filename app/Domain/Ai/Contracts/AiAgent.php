<?php

declare(strict_types=1);

namespace App\Domain\Ai\Contracts;

use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Domain\Progress\ValueObjects\ProgressNarrative;

interface AiAgent
{
    public function composeDietPlan(string $prompt): DietMenu;

    public function composeProgressAnalysis(string $prompt): ProgressNarrative;

    /**
     * @template T of object
     *
     * @param  list<AiImage>  $images
     * @param  class-string<T>  $outputClass
     * @return T
     */
    public function interpretImages(string $prompt, array $images, string $outputClass): object;

    public function isConfigured(): bool;
}
