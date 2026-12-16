<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class DietPlanMealDraft
{
    public string $meal;

    /**
     * @var list<DietPlanFoodDraft>
     */
    #[SchemaProperty(anyOf: [DietPlanFoodDraft::class], min: 1)]
    public array $foods;
}
