<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class DietPlanDayDraft
{
    public int $index;

    public string $label;

    /**
     * @var list<DietPlanMealDraft>
     */
    #[SchemaProperty(anyOf: [DietPlanMealDraft::class], min: 1)]
    public array $meals;
}
