<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class ScaleMetricDraft
{
    #[SchemaProperty(
        description: 'Tipo del número visible: weight_kg | body_fat | muscle | water | bmi | user_profile | bone | kcal | unknown',
        required: true,
    )]
    public string $kind = 'unknown';

    #[SchemaProperty(
        description: 'Valor numérico tal cual se ve (con decimal si lo tiene).',
        required: true,
    )]
    public float $value = 0.0;
}
