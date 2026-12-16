<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Ai;

use App\Infrastructure\Ai\Neuron\Draft\DietPlanDraft;
use NeuronAI\StructuredOutput\JsonSchema;
use PHPUnit\Framework\TestCase;

class DietPlanDraftSchemaTest extends TestCase
{
    public function test_it_describes_days_meals_foods_and_grams_per_member(): void
    {
        $schema = JsonSchema::make()->generate(DietPlanDraft::class);
        $encoded = json_encode($schema);

        $this->assertIsString($encoded);
        $this->assertStringNotContainsString('shopping', $encoded);
        $this->assertStringNotContainsString('budget', $encoded);
        $this->assertStringNotContainsString('compra', $encoded);

        $day = $schema['properties']['days']['items'];
        $meal = $day['properties']['meals']['items'];
        $food = $meal['properties']['foods']['items'];
        $portion = $food['properties']['portions']['items'];

        $this->assertSame(['days'], array_keys($schema['properties']));
        $this->assertSame(1, $schema['properties']['days']['minItems']);
        $this->assertSame(['index', 'label', 'meals'], array_keys($day['properties']));
        $this->assertSame(['meal', 'foods'], array_keys($meal['properties']));
        $this->assertSame(['name', 'portions'], array_keys($food['properties']));
        $this->assertSame(['userId', 'grams'], array_keys($portion['properties']));
    }
}
