<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroceryListItem extends Model
{
    protected $fillable = [
        'meal_plan_id',
        'ingredient_id',
        'quantity',
        'unit',
        'estimated_price',
        'price_status',
        'source_name',
        'observed_at',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'estimated_price' => 'integer',
            'observed_at' => 'date',
            'checked_at' => 'datetime',
        ];
    }

    public function mealPlan(): BelongsTo
    {
        return $this->belongsTo(MealPlan::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
