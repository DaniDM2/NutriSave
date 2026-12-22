<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Pdf\Contracts\PdfGenerator;
use App\Domain\Pdf\ValueObjects\PdfDocument;

final class FakePdfGenerator implements PdfGenerator
{
    public string $view = '';

    /** @var array<string, mixed> */
    public array $data = [];

    public string $filename = '';

    /**
     * @param  array<string, mixed>  $data
     */
    public function fromView(string $view, array $data, string $filename): PdfDocument
    {
        $this->view = $view;
        $this->data = $data;
        $this->filename = $filename;

        return new PdfDocument($filename, '%PDF-fake');
    }
}
