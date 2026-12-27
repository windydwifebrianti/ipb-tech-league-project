<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'instructions',
        'cooking_minutes',
        'servings',
        'cuisine_tag',
        'spice_level',
        'emoji',
        'source',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cooking_minutes' => 'integer',
            'servings' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }
}
