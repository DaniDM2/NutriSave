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
                'Lees fotografías de básculas de baño para NutriSave (p. ej. Silvercrest).',
                'Pueden llegar varias fotos del mismo pesaje: la pantalla cicla peso, IMC, kcal y porcentajes.',
                'Solo te interesan peso en kg y porcentajes de grasa, músculo y agua.',
                'Los campos que no aparezcan en ninguna foto deben quedar en null.',
            ],
            steps: [
                'Copia el peso junto a la etiqueta kg tal cual se ve, con su decimal (80.8 sigue 80.8; no redondees a 81).',
                'bodyFat solo si hay icono de persona/silueta/grasa o etiqueta fat/grasa/BF.',
                'muscle solo si hay icono de músculo/brazo o etiqueta muscle/músculo. Nunca uses el porcentaje de las ondas.',
                'water solo si hay icono de ondas o gota, o etiqueta water/agua/TBW. Las ondas son agua, no músculo.',
                'Ignora el IMC (BMI) y las kcal. No los copies a ningún campo.',
                'Ignora la masa ósea (porcentaje bajo, icono de hueso). No la trates como grasa, músculo ni agua.',
                'Combina las fotos del mismo pesaje. Si un valor no está en ninguna, déjalo en null: no inventes ni estimes (p. ej. agua ~55–60).',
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
