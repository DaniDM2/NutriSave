<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class DietPlanDraft
{
    /**
     * @var list<DietPlanDayDraft>
     */
    #[SchemaProperty(anyOf: [DietPlanDayDraft::class], min: 1)]
    public array $days;
}
