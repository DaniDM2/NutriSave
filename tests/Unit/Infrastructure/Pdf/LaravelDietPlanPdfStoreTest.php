<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Pdf;

use App\Infrastructure\Pdf\LaravelDietPlanPdfStore;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaravelDietPlanPdfStoreTest extends TestCase
{
    public function test_it_deletes_a_stored_pdf(): void
    {
        Storage::fake('local');
        $store = new LaravelDietPlanPdfStore;
        $store->put('diet-plans/1/1.pdf', '%PDF-stored');

        $store->delete('diet-plans/1/1.pdf');

        $this->assertFalse($store->exists('diet-plans/1/1.pdf'));
    }

    public function test_it_ignores_a_missing_pdf_when_deleting(): void
    {
        Storage::fake('local');
        $store = new LaravelDietPlanPdfStore;

        $store->delete('diet-plans/1/missing.pdf');

        $this->assertFalse($store->exists('diet-plans/1/missing.pdf'));
    }
}
