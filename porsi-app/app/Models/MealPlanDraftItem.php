<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealPlanDraftItem extends Model
{
    protected $fillable = [
        'draft_id',
        'day_number',
        'recipe_id',
        'servings',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'servings' => 'integer',
        ];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(MealPlanDraft::class, 'draft_id');
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
