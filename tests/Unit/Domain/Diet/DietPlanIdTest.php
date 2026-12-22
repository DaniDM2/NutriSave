<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Diet;

use App\Domain\Diet\Exceptions\InvalidDietPlanId;
use App\Domain\Diet\ValueObjects\DietPlanId;
use PHPUnit\Framework\TestCase;

class DietPlanIdTest extends TestCase
{
    public function test_it_accepts_a_positive_integer(): void
    {
        $id = new DietPlanId(1);

        $this->assertSame(1, $id->value);
    }

    public function test_it_rejects_zero(): void
    {
        $this->expectException(InvalidDietPlanId::class);

        new DietPlanId(0);
    }

    public function test_it_rejects_a_negative_integer(): void
    {
        $this->expectException(InvalidDietPlanId::class);

        new DietPlanId(-1);
    }
}
