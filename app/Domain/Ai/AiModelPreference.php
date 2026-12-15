<?php

declare(strict_types=1);

namespace App\Domain\Ai;

enum AiModelPreference: string
{
    case Primary = 'primary';
    case Fallback = 'fallback';
}
