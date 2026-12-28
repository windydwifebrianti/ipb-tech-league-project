<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealPlan extends Model
{
    protected $fillable = [
        'user_id',
        'source_draft_id',
        'title',
        'period_days',
        'servings',
        'budget_amount',
        'estimated_total',
        'price_data_status',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'period_days' => 'integer',
            'servings' => 'integer',
            'budget_amount' => 'integer',
            'estimated_total' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceDraft(): BelongsTo
    {
        return $this->belongsTo(MealPlanDraft::class, 'source_draft_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealPlanItem::class)->orderBy('day_number');
    }

    public function groceryItems(): HasMany
    {
        return $this->hasMany(GroceryListItem::class);
    }
}
