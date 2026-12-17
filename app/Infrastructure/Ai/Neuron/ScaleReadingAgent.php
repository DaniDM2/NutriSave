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
                'Tu trabajo es listar solo los números visibles y etiquetar cada uno. No inventes valores.',
            ],
            steps: [
                'Por cada número claro en alguna foto, añade un ítem {kind, value}.',
                'weight_kg: número junto a la etiqueta kg (copia el decimal; 81.8 no es 81).',
                'user_profile: entero 1–10 junto al icono pequeño de persona (no es un %).',
                'bmi: número junto a BMI/IMC.',
                'water: % junto a ondas/gota o etiqueta water/agua/TBW. Nunca el icono de hueso.',
                'body_fat: % junto a etiqueta fat/grasa/BF o icono de grasa (no el perfil de usuario).',
                'muscle: % junto a etiqueta muscle/músculo o icono de brazo (nunca las ondas ni el hueso).',
                'bone: % junto al icono de hueso (masa ósea). No es water ni body_fat.',
                'kcal: calorías. unknown: no sepas.',
                'Si body_fat, muscle o water no aparecen, no los incluyas. Prefiere omitir a inventar.',
                'Ejemplo A: perfil 1, 81.8 kg, BMI 26.1, ondas 57.1% → [{user_profile,1},{weight_kg,81.8},{bmi,26.1},{water,57.1}].',
                'Ejemplo B: perfil 1, 81.8 kg, BMI 26.1, hueso 11.5% → [{user_profile,1},{weight_kg,81.8},{bmi,26.1},{bone,11.5}]. Sin water, body_fat ni muscle.',
            ],
            output: [
                'JSON con metrics: lista de {kind, value}. kinds: weight_kg, body_fat, muscle, water, bmi, user_profile, bone, kcal, unknown.',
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
