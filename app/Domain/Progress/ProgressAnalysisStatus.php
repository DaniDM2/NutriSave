<?php

declare(strict_types=1);

namespace App\Domain\Progress;

enum ProgressAnalysisStatus: string
{
    case Ready = 'ready';
    case Failed = 'failed';
}
