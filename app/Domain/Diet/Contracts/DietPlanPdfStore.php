<?php

declare(strict_types=1);

namespace App\Domain\Diet\Contracts;

interface DietPlanPdfStore
{
    public function put(string $path, string $contents): void;

    public function exists(string $path): bool;

    public function get(string $path): string;

    public function delete(string $path): void;
}
