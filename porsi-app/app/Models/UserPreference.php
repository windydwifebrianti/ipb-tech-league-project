<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends Model
{
    protected $fillable = [
        'user_id',
        'budget_amount',
        'period_days',
        'servings',
        'preferences_json',
        'allergens_json',
        'max_cooking_minutes',
    ];

    protected function casts(): array
    {
        return [
            'budget_amount' => 'integer',
            'period_days' => 'integer',
            'servings' => 'integer',
            'preferences_json' => 'array',
            'allergens_json' => 'array',
            'max_cooking_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
