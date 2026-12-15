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
                'Pueden llegar varias fotos del mismo pesaje: la pantalla cicla peso, IMC, kcal y porcentajes.',
                'Solo te interesan peso en kg y porcentajes de grasa, músculo y agua.',
            ],
            steps: [
                'Identifica el peso en kilogramos (etiqueta kg).',
                'Asigna bodyFat, muscle y water solo si el icono o la etiqueta lo dejan claro (grasa, músculo, ondas de agua).',
                'Ignora el IMC (BMI) y las kcal (metabolismo de la báscula). No los copies a ningún campo.',
                'Ignora la masa ósea (porcentaje bajo, icono de hueso). No la trates como grasa, músculo ni agua.',
                'Acepta etiquetas en español, inglés o dígitos con icono.',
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
