<?php

declare(strict_types=1);

namespace Tests\Feature\Diet;

use App\Application\Diet\DietPlanFoodLine;
use App\Application\Diet\DietPlanMealRow;
use App\Application\Diet\DietPlanTable;
use App\Application\Diet\DietPlanWeek;
use App\Infrastructure\Pdf\DomPdfGenerator;
use Tests\TestCase;

class DietPlanPdfViewTest extends TestCase
{
    public function test_it_renders_a_landscape_a4_pdf_for_a_single_week(): void
    {
        $data = [
            'householdName' => 'Casa Ada',
            'durationDays' => 7,
            'table' => new DietPlanTable([
                new DietPlanWeek(null, ['Lunes'], [
                    new DietPlanMealRow('Desayuno', [
                        [new DietPlanFoodLine('Avena', ['Ada · 60 g', 'Bob · 40 g'])],
                    ]),
                ]),
            ]),
        ];

        $html = view('pdf.diet-plan', $data)->render();
        $document = (new DomPdfGenerator)->fromView('pdf.diet-plan', $data, 'nutrisave-dieta-1.pdf');

        $this->assertStringContainsString('Casa Ada', $html);
        $this->assertStringContainsString('Lunes', $html);
        $this->assertStringContainsString('Desayuno', $html);
        $this->assertStringContainsString('Avena', $html);
        $this->assertStringContainsString('Ada · 60 g', $html);
        $this->assertStringContainsString('Bob · 40 g', $html);
        $this->assertStringNotContainsString('Semana 1', $html);
        $this->assertStringContainsString('size: A4 landscape', $html);
        $this->assertSame('nutrisave-dieta-1.pdf', $document->filename);
        $this->assertStringStartsWith('%PDF', $document->binary);
        $this->assertSame(1, preg_match('/\/MediaBox \[0\.000 0\.000 (\d+\.\d+) (\d+\.\d+)\]/', $document->binary, $box));
        $this->assertEqualsWithDelta(841.89, (float) $box[1], 0.1);
        $this->assertEqualsWithDelta(595.28, (float) $box[2], 0.1);
    }

    public function test_it_titles_each_week_when_the_plan_spans_two(): void
    {
        $data = [
            'householdName' => 'Casa Ada',
            'durationDays' => 14,
            'table' => new DietPlanTable([
                new DietPlanWeek('Semana 1', ['Lunes', 'Martes'], [
                    new DietPlanMealRow('Desayuno', [
                        [new DietPlanFoodLine('Avena', ['Ada · 60 g'])],
                        [],
                    ]),
                ]),
                new DietPlanWeek('Semana 2', ['Lunes'], [
                    new DietPlanMealRow('Cena', [
                        [new DietPlanFoodLine('Arroz', ['Bob · 150 g'])],
                    ]),
                ]),
            ]),
        ];

        $html = view('pdf.diet-plan', $data)->render();

        $this->assertStringContainsString('Semana 1', $html);
        $this->assertStringContainsString('Semana 2', $html);
        $this->assertStringContainsString('Lunes', $html);
        $this->assertStringContainsString('Martes', $html);
        $this->assertStringNotContainsString('Semana 2 · Lunes', $html);
        $this->assertStringContainsString('Avena', $html);
        $this->assertStringContainsString('Ada · 60 g', $html);
        $this->assertStringContainsString('Arroz', $html);
        $this->assertStringContainsString('Bob · 150 g', $html);
    }
}
