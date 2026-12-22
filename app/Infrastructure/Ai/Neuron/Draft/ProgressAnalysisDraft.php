<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class ProgressAnalysisDraft
{
    #[SchemaProperty(
        description: 'Resumen breve del progreso con los datos recibidos. No inventes cifras.',
        required: true,
    )]
    public string $summary = '';

    #[SchemaProperty(
        description: 'Recomendación profesional para el siguiente periodo. No recalcules kcal ni deltas.',
        required: true,
    )]
    public string $recommendation = '';
}
