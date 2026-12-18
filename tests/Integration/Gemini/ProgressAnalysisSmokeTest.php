<?php

declare(strict_types=1);

namespace Tests\Integration\Gemini;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Progress\ValueObjects\ProgressNarrative;
use App\Infrastructure\Ai\NeuronAiAgent;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('gemini')]
class ProgressAnalysisSmokeTest extends TestCase
{
    public function test_it_returns_a_structured_progress_analysis_from_gemini(): void
    {
        $this->skipUnlessGeminiSmokeIsEnabled();

        $agent = $this->app->make(AiAgent::class);

        $this->assertInstanceOf(NeuronAiAgent::class, $agent);

        $narrative = $agent->composeProgressAnalysis($this->minimalProgressPrompt());

        $this->assertInstanceOf(ProgressNarrative::class, $narrative);
        $this->assertNotSame('', $narrative->summary);
        $this->assertNotSame('', $narrative->recommendation);
    }

    private function skipUnlessGeminiSmokeIsEnabled(): void
    {
        $smoke = getenv('GEMINI_SMOKE');
        $key = config('neuron.provider.gemini.key');

        if ($smoke !== '1' || ! is_string($key) || trim($key) === '') {
            $this->markTestSkipped('Gemini smoke requires GEMINI_KEY and GEMINI_SMOKE=1.');
        }
    }

    private function minimalProgressPrompt(): string
    {
        return implode("\n", [
            'Sexo: male',
            'Edad: 30',
            'AlturaCm: 180',
            'Actividad: moderate',
            'Deportes: ninguno',
            'Objetivo: maintain',
            'PesoActual: 80',
            'ImcActual: 24.7',
            'GrasaActual: 18.5',
            'MusculoActual: 42',
            'AguaActual: 55',
            'FechaActual: 2026-12-18 10:00',
            'PesoAnterior: 81.2',
            'ImcAnterior: 25.1',
            'GrasaAnterior: 18.9',
            'MusculoAnterior: 41.7',
            'AguaAnterior: 54.6',
            'FechaAnterior: 2026-12-11 10:00',
            'deltaPeso: -1.2',
            'deltaGrasa: -0.4',
            'deltaMusculo: 0.3',
            'deltaAgua: 0.4',
            'Las kcal y los deltas ya están calculados; no los recalcules.',
        ]);
    }
}
