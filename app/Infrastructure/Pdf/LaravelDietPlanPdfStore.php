<?php

declare(strict_types=1);

namespace App\Infrastructure\Pdf;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use Illuminate\Support\Facades\Storage;

final class LaravelDietPlanPdfStore implements DietPlanPdfStore
{
    public function put(string $path, string $contents): void
    {
        Storage::disk('local')->put($path, $contents);
    }

    public function exists(string $path): bool
    {
        return Storage::disk('local')->exists($path);
    }
}
