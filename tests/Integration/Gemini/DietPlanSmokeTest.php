<?php

declare(strict_types=1);

namespace Tests\Integration\Gemini;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Diet\ValueObjects\DietMenu;
use App\Infrastructure\Ai\NeuronAiAgent;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('gemini')]
class DietPlanSmokeTest extends TestCase
{
    public function test_it_returns_a_structured_diet_menu_from_gemini(): void
    {
        $this->skipUnlessGeminiSmokeIsEnabled();

        $agent = $this->app->make(AiAgent::class);

        $this->assertInstanceOf(NeuronAiAgent::class, $agent);

        $menu = $agent->composeDietPlan($this->minimalHouseholdPrompt());

        $this->assertInstanceOf(DietMenu::class, $menu);
        $this->assertNotSame([], $menu->days);

        foreach ($menu->days as $day) {
            $this->assertNotSame([], $day->meals);

            foreach ($day->meals as $meal) {
                $this->assertContains($meal->meal, ['breakfast', 'lunch', 'dinner', 'snack']);
                $this->assertNotSame([], $meal->foods);

                foreach ($meal->foods as $food) {
                    $this->assertNotSame([], $food->portions);

                    foreach ($food->portions as $portion) {
                        $this->assertGreaterThan(0, $portion->userId->value);
                        $this->assertGreaterThan(0, $portion->grams);
                    }
                }
            }
        }
    }

    private function skipUnlessGeminiSmokeIsEnabled(): void
    {
        $smoke = getenv('GEMINI_SMOKE');
        $key = config('neuron.provider.gemini.key');

        if ($smoke !== '1' || ! is_string($key) || trim($key) === '') {
            $this->markTestSkipped('Gemini smoke requires GEMINI_KEY and GEMINI_SMOKE=1.');
        }
    }

    private function minimalHouseholdPrompt(): string
    {
        return implode("\n", [
            'Duración: 1',
            'Días:',
            '- 0 Lunes',
            'Incluir: avena, huevos, pollo, arroz, verduras',
            'Miembros:',
            '- userId 1 objetivo maintain peso 75 objetivoKcal 2200 proteina 140 grasa 70 carbohidratos 250',
        ]);
    }
}
