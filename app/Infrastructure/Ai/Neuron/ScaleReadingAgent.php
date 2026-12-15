<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron;

use NeuronAI\Agent\Agent;
use NeuronAI\Agent\SystemPrompt;
use NeuronAI\Laravel\Facades\AIProvider;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;

class ScaleReadingAgent extends Agent
{
    protected function provider(): AIProviderInterface
    {
        return AIProvider::driver();
    }

    public function instructions(): string
    {
        return (string) new SystemPrompt(
            background: [
                'Lees fotografías de básculas de baño para NutriSave.',
                'Extraes solo los números que se ven en la pantalla.',
            ],
            steps: [
                'Identifica el peso en kilogramos y, si aparecen, el porcentaje de grasa, músculo y agua.',
                'Acepta etiquetas en español o dígitos sin etiqueta.',
                'Si un valor no se ve con claridad, déjalo en null. No inventes ni estimes.',
            ],
            output: [
                'JSON con weightKg, bodyFat, muscle y water; cada uno number o null.',
            ],
        );
    }

    /**
     * @return ToolInterface[]|ToolkitInterface[]
     */
    protected function tools(): array
    {
        return [];
    }
}
