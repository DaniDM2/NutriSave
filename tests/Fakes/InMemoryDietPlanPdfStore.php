<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Exceptions\DietPlanPdfMissing;

final class InMemoryDietPlanPdfStore implements DietPlanPdfStore
{
    /** @var array<string, string> */
    public array $files = [];

    public function put(string $path, string $contents): void
    {
        $this->files[$path] = $contents;
    }

    public function exists(string $path): bool
    {
        return isset($this->files[$path]);
    }

    public function get(string $path): string
    {
        if (! isset($this->files[$path])) {
            throw new DietPlanPdfMissing;
        }

        return $this->files[$path];
    }

    public function delete(string $path): void
    {
        unset($this->files[$path]);
    }
}
