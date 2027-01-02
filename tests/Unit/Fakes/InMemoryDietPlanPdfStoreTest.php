<?php

declare(strict_types=1);

namespace Tests\Unit\Fakes;

use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryDietPlanPdfStore;

class InMemoryDietPlanPdfStoreTest extends TestCase
{
    public function test_it_deletes_a_stored_pdf(): void
    {
        $store = new InMemoryDietPlanPdfStore;
        $store->put('diet-plans/1/1.pdf', '%PDF-stored');

        $store->delete('diet-plans/1/1.pdf');

        $this->assertFalse($store->exists('diet-plans/1/1.pdf'));
    }

    public function test_it_ignores_a_missing_pdf_when_deleting(): void
    {
        $store = new InMemoryDietPlanPdfStore;

        $store->delete('diet-plans/1/missing.pdf');

        $this->assertFalse($store->exists('diet-plans/1/missing.pdf'));
    }
}
