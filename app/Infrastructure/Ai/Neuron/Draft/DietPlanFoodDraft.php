<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class DietPlanFoodDraft
{
    public string $name;

    /**
     * @var list<MemberPortionDraft>
     */
    #[SchemaProperty(anyOf: [MemberPortionDraft::class], min: 1)]
    public array $portions;
}
