<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProgressAnalysis extends Model
{
    protected $fillable = [
        'user_id',
        'body_snapshot_id',
        'previous_body_snapshot_id',
        'summary',
        'recommendation',
        'weight_delta_kg',
        'body_fat_delta',
        'muscle_delta',
        'water_delta',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_delta_kg' => 'float',
            'body_fat_delta' => 'float',
            'muscle_delta' => 'float',
            'water_delta' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<BodySnapshot, $this>
     */
    public function bodySnapshot(): BelongsTo
    {
        return $this->belongsTo(BodySnapshot::class);
    }
}
