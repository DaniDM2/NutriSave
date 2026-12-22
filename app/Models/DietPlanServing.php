<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DietPlanServing extends Model
{
    protected $fillable = [
        'diet_plan_id',
        'day_index',
        'day_label',
        'meal',
        'food_name',
        'user_id',
        'grams',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_index' => 'integer',
            'grams' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DietPlan, $this>
     */
    public function dietPlan(): BelongsTo
    {
        return $this->belongsTo(DietPlan::class);
    }
}
