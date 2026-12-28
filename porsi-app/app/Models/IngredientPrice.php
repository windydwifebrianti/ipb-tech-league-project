<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientPrice extends Model
{
    protected $fillable = [
        'ingredient_id',
        'region',
        'price_amount',
        'price_unit',
        'unit_quantity',
        'source_name',
        'source_url',
        'observed_at',
        'data_status',
    ];

    protected function casts(): array
    {
        return [
            'price_amount' => 'integer',
            'unit_quantity' => 'float',
            'observed_at' => 'date',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
