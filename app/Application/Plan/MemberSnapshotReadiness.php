<?php

declare(strict_types=1);

namespace App\Application\Plan;

enum MemberSnapshotReadiness: string
{
    case MissingProfile = 'missing_profile';
    case MissingSnapshot = 'missing_snapshot';
    case Stale = 'stale';
    case Current = 'current';
}
