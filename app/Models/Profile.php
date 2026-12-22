<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $birth_date
 * @property list<string> $sports
 */
final class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'sex',
        'birth_date',
        'height_cm',
        'activity_level',
        'sports',
        'goal',
        'cadence',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sports' => 'array',
            'cadence' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
