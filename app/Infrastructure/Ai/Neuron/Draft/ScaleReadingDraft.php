<?php

declare(strict_types=1);

namespace App\Infrastructure\Ai\Neuron\Draft;

use NeuronAI\StructuredOutput\SchemaProperty;

final class ScaleReadingDraft
{
    /**
     * @var list<ScaleMetricDraft>
     */
    #[SchemaProperty(
        description: 'Solo números que se ven en las fotos, cada uno con su tipo. No inventes métricas que no aparecen.',
        anyOf: [ScaleMetricDraft::class],
        required: true,
    )]
    public array $metrics = [];
}
