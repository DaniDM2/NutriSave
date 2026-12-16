<?php

declare(strict_types=1);

namespace App\Domain\Diet\ValueObjects;

use App\Domain\Diet\Exceptions\InvalidDietMenu;
use App\Domain\Shared\Exceptions\InvalidUserId;
use App\Domain\Shared\ValueObjects\UserId;

final readonly class MemberPortion
{
    public UserId $userId;

    public function __construct(
        int $userId,
        public int $grams,
    ) {
        if ($grams < 1) {
            throw new InvalidDietMenu;
        }

        try {
            $this->userId = new UserId($userId);
        } catch (InvalidUserId) {
            throw new InvalidDietMenu;
        }
    }
}
