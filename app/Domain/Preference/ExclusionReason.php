<?php

declare(strict_types=1);

namespace App\Domain\Preference;

enum ExclusionReason: string
{
    case Allergy = 'allergy';
    case Dislike = 'dislike';
}
