<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class FoodPreference extends Model
{
    protected $fillable = [
        'household_id',
        'user_id',
        'kind',
        'name',
        'reason',
    ];
}
