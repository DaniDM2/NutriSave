<?php

declare(strict_types=1);

namespace App\Application\Preference;

use App\Domain\Preference\ValueObjects\FoodPreferenceId;

final readonly class FoodIncludeView
{
    public function __construct(
        public FoodPreferenceId $id,
        public string $name,
    ) {}
}
