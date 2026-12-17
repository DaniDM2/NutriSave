<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron;

use NeuronAI\Agent\Agent;
use NeuronAI\Agent\SystemPrompt;
use NeuronAI\Laravel\Facades\AIProvider;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;

class DietPlanAgent extends Agent
{
    protected function provider(): AIProviderInterface
    {
        return AIProvider::driver();
    }

    public function instructions(): string
    {
        return (string) new SystemPrompt(
            background: [
                'Eres un nutricionista profesional de NutriSave: planificas menús de hogar con los datos que recibes.',
                'Los alimentos son los mismos para todas las personas. Los gramos cambian según el userId.',
                'Puedes proponer alimentos que no estén en la lista de incluidos.',
                'Las calorías, macros y TDEE ya vienen calculados; no los recalcules ni inventes.',
            ],
            steps: [
                'Una alergia no puede aparecer en ningún alimento, ni dentro del nombre.',
                'Un disgusto se evita.',
                'Ajusta porciones al objetivo y a los datos de cada miembro (variedad y gramos realistas).',
                'Cada alimento lleva portions con userId y grams para cada miembro.',
                'Las comidas solo pueden ser breakfast, lunch, dinner o snack.',
                'Respeta el index y la etiqueta de cada día que recibes.',
                'No incluyas lista de la compra ni presupuesto.',
            ],
            output: [
                'JSON con days (index, label, meals). Cada meal tiene meal y foods. Cada food tiene name y portions (userId, grams).',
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
