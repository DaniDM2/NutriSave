<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Progress;

use App\Domain\Progress\Exceptions\InvalidProgressAnalysisId;
use App\Domain\Progress\ValueObjects\ProgressAnalysisId;
use PHPUnit\Framework\TestCase;

class ProgressAnalysisIdTest extends TestCase
{
    public function test_it_accepts_a_positive_integer(): void
    {
        $id = new ProgressAnalysisId(1);

        $this->assertSame(1, $id->value);
    }

    public function test_it_rejects_zero(): void
    {
        $this->expectException(InvalidProgressAnalysisId::class);

        new ProgressAnalysisId(0);
    }

    public function test_it_rejects_a_negative_integer(): void
    {
        $this->expectException(InvalidProgressAnalysisId::class);

        new ProgressAnalysisId(-1);
    }
}
