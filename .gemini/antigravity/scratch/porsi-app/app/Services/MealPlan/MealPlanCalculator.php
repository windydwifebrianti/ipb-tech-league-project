<?php

namespace App\Services\MealPlan;

use App\Models\IngredientPrice;
use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\UserPreference;

class MealPlanCalculator
{
    /**
     * Aggregate recipe ingredients and subtract user's pantry inventory.
     *
     * @param  array<int, array{recipe_id: int, servings?: int}>  $recipeSelections
     */
    public function calculateGroceryRequirements(array $recipeSelections, int $userId): array
    {
        $recipeIds = collect($recipeSelections)->pluck('recipe_id')->unique()->values()->all();
        $recipes = Recipe::with('ingredients.ingredient')
            ->whereIn('id', $recipeIds)
            ->get()
            ->keyBy('id');

        $aggregated = [];

        foreach ($recipeSelections as $selection) {
            $recipeId = (int) ($selection['recipe_id'] ?? 0);
            $recipe = $recipes->get($recipeId);
            if (! $recipe) {
                continue;
            }

            $targetServings = max(1, (int) ($selection['servings'] ?? $recipe->servings));
            $scale = $targetServings / max(1, $recipe->servings);

            foreach ($recipe->ingredients as $ri) {
                $ing = $ri->ingredient;
                $key = $ing->id . ':' . strtolower($ri->unit);

                if (! isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'ingredient_id' => $ing->id,
                        'name' => $ing->name,
                        'canonical_name' => $ing->canonical_name,
                        'category' => $ing->category,
                        'emoji' => $ing->emoji ?? '🧺',
                        'required_quantity' => 0.0,
                        'unit' => $ri->unit,
                    ];
                }

                $aggregated[$key]['required_quantity'] += round($ri->quantity * $scale, 2);
            }
        }

        $pantryItems = PantryItem::with('ingredient')
            ->where('user_id', $userId)
            ->get()
            ->groupBy('ingredient_id');

        $requirements = [];
        $pantryUsedSummary = [];
        $unsupportedConversions = [];

        foreach ($aggregated as $item) {
            $reqQty = $item['required_quantity'];
            $pantryUsed = 0.0;

            $userStock = $pantryItems->get($item['ingredient_id']);
            if ($userStock) {
                foreach ($userStock as $stock) {
                    if (strtolower($stock->unit) === strtolower($item['unit'])) {
                        $take = min($reqQty - $pantryUsed, (float) $stock->quantity);
                        if ($take > 0) {
                            $pantryUsed += $take;
                        }
                    } else {
                        $unsupportedConversions[] = [
                            'ingredient' => $item['name'],
                            'pantry_unit' => $stock->unit,
                            'recipe_unit' => $item['unit'],
                            'message' => "Satuan pantry ({$stock->unit}) berbeda dengan resep ({$item['unit']}) untuk {$item['name']}; stok tidak dikurangkan otomatis.",
                        ];
                    }
                }
            }

            $netQty = max(0.0, round($reqQty - $pantryUsed, 2));

            if ($pantryUsed > 0) {
                $pantryUsedSummary[] = [
                    'ingredient_id' => $item['ingredient_id'],
                    'name' => $item['name'],
                    'emoji' => $item['emoji'],
                    'quantity_used' => round($pantryUsed, 2),
                    'unit' => $item['unit'],
                ];
            }

            $requirements[] = [
                'ingredient_id' => $item['ingredient_id'],
                'name' => $item['name'],
                'category' => $item['category'],
                'emoji' => $item['emoji'],
                'required_quantity' => round($reqQty, 2),
                'pantry_used' => round($pantryUsed, 2),
                'net_quantity' => $netQty,
                'unit' => $item['unit'],
            ];
        }

        return [
            'requirements' => array_values($requirements),
            'pantry_used_summary' => $pantryUsedSummary,
            'unsupported_conversions' => $unsupportedConversions,
        ];
    }

    /**
     * Deterministically compute plan cost from ingredient_prices dataset.
     *
     * @param  array<int, array<string, mixed>>  $requirements
     */
    public function calculatePlanCost(array $requirements, string $region = 'Jabodetabek'): array
    {
        $ingredientIds = collect($requirements)
            ->where('net_quantity', '>', 0)
            ->pluck('ingredient_id')
            ->unique()
            ->values()
            ->all();

        $prices = IngredientPrice::whereIn('ingredient_id', $ingredientIds)
            ->where('region', $region)
            ->get()
            ->keyBy('ingredient_id');

        $pricedItems = [];
        $missingPrices = [];
        $statuses = [];
        $estimatedTotal = 0;

        foreach ($requirements as $req) {
            $netQty = (float) ($req['net_quantity'] ?? 0);
            if ($netQty <= 0) {
                continue;
            }

            $price = $prices->get($req['ingredient_id']);
            if (! $price || strtolower($price->price_unit) !== strtolower($req['unit'])) {
                $missingPrices[] = [
                    'ingredient_id' => $req['ingredient_id'],
                    'name' => $req['name'],
                    'unit' => $req['unit'],
                    'reason' => $price ? 'Satuan harga tidak cocok' : 'Data harga tidak tersedia',
                ];
                $statuses[] = 'missing';

                $pricedItems[] = array_merge($req, [
                    'estimated_price' => null,
                    'price_status' => 'missing',
                    'source_name' => null,
                    'observed_at' => null,
                ]);
                continue;
            }

            $rawCost = ($netQty / max(0.01, (float) $price->unit_quantity)) * $price->price_amount;
            $itemCost = (int) (ceil($rawCost / 100) * 100);
            $estimatedTotal += $itemCost;
            $statuses[] = $price->data_status;

            $pricedItems[] = array_merge($req, [
                'estimated_price' => $itemCost,
                'price_status' => $price->data_status,
                'source_name' => $price->source_name,
                'observed_at' => $price->observed_at?->toDateString(),
            ]);
        }

        $overallStatus = 'simulation';
        if (in_array('missing', $statuses, true)) {
            $overallStatus = 'missing';
        } elseif (! empty($statuses) && count(array_unique($statuses)) === 1) {
            $overallStatus = $statuses[0];
        }

        return [
            'items' => $pricedItems,
            'estimated_total' => $estimatedTotal,
            'missing_prices' => $missingPrices,
            'price_data_status' => $overallStatus,
            'region' => $region,
        ];
    }

    /**
     * Validate schedule, allergens (hard constraint), cooking time, and budget.
     */
    public function validatePlanConstraints(
        array $schedule,
        array $costResult,
        UserPreference $prefs,
        ?int $overrideBudget = null,
        ?int $overrideDays = null,
        ?int $overrideMaxMinutes = null,
        bool $avoidSpicy = false
    ): array {
        $budget = $overrideBudget ?? $prefs->budget_amount;
        $days = $overrideDays ?? $prefs->period_days;
        $maxMinutes = $overrideMaxMinutes ?? $prefs->max_cooking_minutes;
        $allergens = array_map(
            fn ($a) => mb_strtolower(trim((string) $a)),
            $prefs->allergens_json ?? []
        );
        $allergens = array_values(array_filter($allergens));

        $violations = [];
        $warnings = [];

        if (count($schedule) !== $days) {
            $violations[] = "Jumlah hari pada rencana (" . count($schedule) . ") tidak sesuai target ({$days} hari).";
        }

        $recipeIds = collect($schedule)->pluck('recipe_id')->unique()->values()->all();
        $recipes = Recipe::with('ingredients.ingredient')
            ->whereIn('id', $recipeIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $incompleteAllergenInfo = false;

        foreach ($schedule as $entry) {
            $day = (int) ($entry['day_number'] ?? 0);
            $recipeId = (int) ($entry['recipe_id'] ?? 0);
            $recipe = $recipes->get($recipeId);

            if (! $recipe) {
                $violations[] = "Hari {$day}: Resep ID {$recipeId} tidak ditemukan di katalog aktif.";
                continue;
            }

            if ($recipe->cooking_minutes > $maxMinutes) {
                $violations[] = "Hari {$day} ({$recipe->name}): waktu masak {$recipe->cooking_minutes} menit melebihi batas {$maxMinutes} menit.";
            }

            if ($avoidSpicy && $recipe->spice_level === 'spicy') {
                $violations[] = "Hari {$day} ({$recipe->name}): level pedas tidak sesuai preferensi tidak pedas.";
            }

            foreach ($recipe->ingredients as $ri) {
                $ing = $ri->ingredient;
                $tags = array_map('mb_strtolower', $ing->allergen_tags_json ?? []);
                $ingName = mb_strtolower($ing->name);

                if ($ing->allergen_tags_json === null) {
                    $incompleteAllergenInfo = true;
                }

                foreach ($allergens as $allergen) {
                    if (in_array($allergen, $tags, true) || str_contains($ingName, $allergen)) {
                        $violations[] = "Hari {$day} ({$recipe->name}): mengandung bahan pantangan/alergen '{$allergen}' ({$ing->name}).";
                    }
                }
            }
        }

        $estimatedTotal = (int) ($costResult['estimated_total'] ?? 0);
        if ($estimatedTotal > $budget) {
            $violations[] = 'Estimasi biaya Rp' . number_format($estimatedTotal, 0, ',', '.') . ' melebihi anggaran Rp' . number_format($budget, 0, ',', '.') . '.';
        }

        if (! empty($costResult['missing_prices'])) {
            $names = collect($costResult['missing_prices'])->pluck('name')->implode(', ');
            $warnings[] = "Harga untuk bahan berikut belum tersedia (status: missing): {$names}. Total biaya belum mencakup bahan tersebut.";
        }

        if (($costResult['price_data_status'] ?? 'simulation') === 'simulation') {
            $warnings[] = 'Harga menggunakan dataset simulasi internal; bukan harga toko aktual.';
        }

        if ($incompleteAllergenInfo) {
            $warnings[] = 'Informasi alergen untuk beberapa bahan belum lengkap; harap periksa daftar bahan secara manual.';
        }

        return [
            'valid' => empty($violations),
            'violations' => array_values(array_unique($violations)),
            'warnings' => array_values(array_unique($warnings)),
            'computed_total' => $estimatedTotal,
            'budget_amount' => $budget,
        ];
    }
}
