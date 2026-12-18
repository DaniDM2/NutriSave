<?php

declare(strict_types=1);

namespace App\Domain\Progress\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

class ProgressAnalysisAlreadyExists extends DomainException {}
