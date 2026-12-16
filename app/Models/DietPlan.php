<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class DietPlan extends Model
{
    protected $fillable = [
        'household_id',
        'input_hash',
        'duration_days',
        'weekdays',
        'menu_json',
        'pdf_path',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'weekdays' => 'array',
        ];
    }

    /**
     * @return HasMany<DietPlanServing, $this>
     */
    public function servings(): HasMany
    {
        return $this->hasMany(DietPlanServing::class);
    }
}
