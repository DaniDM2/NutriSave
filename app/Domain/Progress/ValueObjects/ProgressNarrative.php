<?php

declare(strict_types=1);

namespace App\Domain\Progress\ValueObjects;

use App\Domain\Progress\Exceptions\InvalidProgressRecommendation;
use App\Domain\Progress\Exceptions\InvalidProgressSummary;

final readonly class ProgressNarrative
{
    public string $summary;

    public string $recommendation;

    public function __construct(string $summary, string $recommendation)
    {
        $this->summary = $this->normalized($summary, InvalidProgressSummary::class);
        $this->recommendation = $this->normalized($recommendation, InvalidProgressRecommendation::class);
    }

    /**
     * @param  class-string<InvalidProgressSummary|InvalidProgressRecommendation>  $invalid
     */
    private function normalized(string $value, string $invalid): string
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new $invalid;
        }

        return $trimmed;
    }
}
