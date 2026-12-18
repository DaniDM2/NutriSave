<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Progress;

use App\Domain\Progress\Exceptions\InvalidProgressRecommendation;
use App\Domain\Progress\Exceptions\InvalidProgressSummary;
use App\Domain\Progress\ValueObjects\ProgressNarrative;
use PHPUnit\Framework\TestCase;

class ProgressNarrativeTest extends TestCase
{
    public function test_it_trims_summary_and_recommendation(): void
    {
        $narrative = new ProgressNarrative('  Bajaste de peso.  ', '  Sigue así.  ');

        $this->assertSame('Bajaste de peso.', $narrative->summary);
        $this->assertSame('Sigue así.', $narrative->recommendation);
    }

    public function test_it_rejects_a_blank_summary(): void
    {
        $this->expectException(InvalidProgressSummary::class);

        new ProgressNarrative('   ', 'Sigue así.');
    }

    public function test_it_rejects_a_blank_recommendation(): void
    {
        $this->expectException(InvalidProgressRecommendation::class);

        new ProgressNarrative('Bajaste de peso.', '  ');
    }
}
