<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Shared\Contracts\UserRemover;
use App\Domain\Shared\ValueObjects\UserId;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentUserRemover implements UserRemover
{
    public function delete(UserId $id): void
    {
        $user = User::query()->find($id->value);

        if ($user === null) {
            return;
        }

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->delete();
    }
}
