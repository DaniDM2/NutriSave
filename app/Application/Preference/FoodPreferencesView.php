<?php

declare(strict_types=1);

namespace App\Application\Preference;

final readonly class FoodPreferencesView
{
    /**
     * @param  list<FoodIncludeView>  $includes
     * @param  list<FoodExcludeView>  $excludes
     */
    public function __construct(
        public array $includes,
        public array $excludes,
    ) {}
}
