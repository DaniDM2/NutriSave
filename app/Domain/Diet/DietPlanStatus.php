<?php

declare(strict_types=1);

namespace App\Domain\Diet;

enum DietPlanStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';
}
