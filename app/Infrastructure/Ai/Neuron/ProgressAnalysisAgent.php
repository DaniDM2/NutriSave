<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron;

use NeuronAI\Agent\Agent;
use NeuronAI\Agent\SystemPrompt;
use NeuronAI\Laravel\Facades\AIProvider;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;

class ProgressAnalysisAgent extends Agent
{
    protected function provider(): AIProviderInterface
    {
        return AIProvider::driver();
    }

    public function instructions(): string
    {
        return (string) new SystemPrompt(
            background: [
                'Eres un nutricionista profesional de NutriSave: analizas el progreso corporal con los datos que recibes.',
                'Las calorías, macros, TDEE y los deltas de peso y composición ya vienen calculados; no los recalcules ni inventes.',
            ],
            steps: [
                'Compara el pesaje actual con el anterior cuando exista.',
                'Usa el perfil, el objetivo y los deltas que recibes.',
                'Si no hay pesaje anterior, describe el punto de partida sin inventar cambios.',
                'No diagnostiques enfermedades ni sustituyas un consejo médico.',
            ],
            output: [
                'JSON con summary y recommendation, ambos en español y no vacíos.',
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
