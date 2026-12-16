<?php

declare(strict_types=1);

namespace Tests\Feature\Diet;

use App\Infrastructure\Pdf\DomPdfGenerator;
use Tests\TestCase;

class DietPlanPdfViewTest extends TestCase
{
    public function test_it_renders_an_a4_pdf_with_one_column_per_person(): void
    {
        $data = [
            'householdName' => 'Casa Ada',
            'durationDays' => 7,
            'members' => [
                ['name' => 'Ada'],
                ['name' => 'Bob'],
            ],
            'days' => [
                [
                    'label' => 'Lunes',
                    'meals' => [
                        [
                            'label' => 'Desayuno',
                            'rows' => [
                                ['food' => 'Avena', 'grams' => [60, 40]],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $html = view('pdf.diet-plan', $data)->render();
        $document = (new DomPdfGenerator)->fromView('pdf.diet-plan', $data, 'nutrisave-dieta-1.pdf');

        $this->assertStringContainsString('Casa Ada', $html);
        $this->assertStringContainsString('Ada', $html);
        $this->assertStringContainsString('Bob', $html);
        $this->assertStringContainsString('Avena', $html);
        $this->assertStringContainsString('60 g', $html);
        $this->assertStringContainsString('40 g', $html);
        $this->assertStringContainsString('Este plan no es consejo médico.', $html);
        $this->assertSame('nutrisave-dieta-1.pdf', $document->filename);
        $this->assertStringStartsWith('%PDF', $document->binary);
    }
}
