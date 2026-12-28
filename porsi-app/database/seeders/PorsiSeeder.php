<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\IngredientPrice;
use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PorsiSeeder extends Seeder
{
    public function run(): void
    {
        $demoUser = User::updateOrCreate(
            ['email' => 'demo@porsi.local'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('demo-porsi-2026'),
            ]
        );

        UserPreference::updateOrCreate(
            ['user_id' => $demoUser->id],
            [
                'budget_amount' => 150000,
                'period_days' => 5,
                'servings' => 1,
                'preferences_json' => ['masakan rumahan', 'tidak pedas'],
                'allergens_json' => [],
                'max_cooking_minutes' => 30,
            ]
        );

        $ingredientsData = [
            ['name' => 'Telur ayam', 'canonical_name' => 'telur_ayam', 'category' => 'protein', 'default_unit' => 'butir', 'allergen_tags_json' => ['telur'], 'emoji' => '🥚', 'price' => 2500, 'price_unit' => 'butir', 'unit_qty' => 1],
            ['name' => 'Tempe', 'canonical_name' => 'tempe', 'category' => 'protein', 'default_unit' => 'gram', 'allergen_tags_json' => ['kedelai'], 'emoji' => '🫘', 'price' => 6000, 'price_unit' => 'gram', 'unit_qty' => 250],
            ['name' => 'Tahu putih', 'canonical_name' => 'tahu_putih', 'category' => 'protein', 'default_unit' => 'potong', 'allergen_tags_json' => ['kedelai'], 'emoji' => '🧈', 'price' => 2000, 'price_unit' => 'potong', 'unit_qty' => 1],
            ['name' => 'Beras', 'canonical_name' => 'beras', 'category' => 'karbohidrat', 'default_unit' => 'gram', 'allergen_tags_json' => [], 'emoji' => '🍚', 'price' => 15000, 'price_unit' => 'gram', 'unit_qty' => 1000],
            ['name' => 'Dada ayam', 'canonical_name' => 'dada_ayam', 'category' => 'protein', 'default_unit' => 'gram', 'allergen_tags_json' => [], 'emoji' => '🍗', 'price' => 18000, 'price_unit' => 'gram', 'unit_qty' => 250],
            ['name' => 'Ikan lele', 'canonical_name' => 'ikan_lele', 'category' => 'protein', 'default_unit' => 'ekor', 'allergen_tags_json' => ['ikan'], 'emoji' => '🐟', 'price' => 8000, 'price_unit' => 'ekor', 'unit_qty' => 1],
            ['name' => 'Bayam', 'canonical_name' => 'bayam', 'category' => 'sayur', 'default_unit' => 'ikat', 'allergen_tags_json' => [], 'emoji' => '🥬', 'price' => 4000, 'price_unit' => 'ikat', 'unit_qty' => 1],
            ['name' => 'Kangkung', 'canonical_name' => 'kangkung', 'category' => 'sayur', 'default_unit' => 'ikat', 'allergen_tags_json' => [], 'emoji' => '🥬', 'price' => 3500, 'price_unit' => 'ikat', 'unit_qty' => 1],
            ['name' => 'Wortel', 'canonical_name' => 'wortel', 'category' => 'sayur', 'default_unit' => 'gram', 'allergen_tags_json' => [], 'emoji' => '🥕', 'price' => 5000, 'price_unit' => 'gram', 'unit_qty' => 250],
            ['name' => 'Kol / kubis', 'canonical_name' => 'kol', 'category' => 'sayur', 'default_unit' => 'gram', 'allergen_tags_json' => [], 'emoji' => '🥬', 'price' => 4000, 'price_unit' => 'gram', 'unit_qty' => 250],
            ['name' => 'Tomat', 'canonical_name' => 'tomat', 'category' => 'sayur', 'default_unit' => 'buah', 'allergen_tags_json' => [], 'emoji' => '🍅', 'price' => 2000, 'price_unit' => 'buah', 'unit_qty' => 1],
            ['name' => 'Bawang merah', 'canonical_name' => 'bawang_merah', 'category' => 'bumbu', 'default_unit' => 'siung', 'allergen_tags_json' => [], 'emoji' => '🧅', 'price' => 1000, 'price_unit' => 'siung', 'unit_qty' => 2],
            ['name' => 'Bawang putih', 'canonical_name' => 'bawang_putih', 'category' => 'bumbu', 'default_unit' => 'siung', 'allergen_tags_json' => [], 'emoji' => '🧄', 'price' => 1000, 'price_unit' => 'siung', 'unit_qty' => 2],
            ['name' => 'Cabai merah', 'canonical_name' => 'cabai_merah', 'category' => 'bumbu', 'default_unit' => 'buah', 'allergen_tags_json' => [], 'emoji' => '🌶️', 'price' => 1500, 'price_unit' => 'buah', 'unit_qty' => 2],
            ['name' => 'Kecap manis', 'canonical_name' => 'kecap_manis', 'category' => 'bumbu', 'default_unit' => 'sdm', 'allergen_tags_json' => ['kedelai'], 'emoji' => '🫙', 'price' => 1000, 'price_unit' => 'sdm', 'unit_qty' => 2],
            ['name' => 'Minyak goreng', 'canonical_name' => 'minyak_goreng', 'category' => 'bumbu', 'default_unit' => 'sdm', 'allergen_tags_json' => [], 'emoji' => '🫗', 'price' => 1500, 'price_unit' => 'sdm', 'unit_qty' => 3],
            ['name' => 'Garam', 'canonical_name' => 'garam', 'category' => 'bumbu', 'default_unit' => 'sdt', 'allergen_tags_json' => [], 'emoji' => '🧂', 'price' => 500, 'price_unit' => 'sdt', 'unit_qty' => 2],
            ['name' => 'Gula pasir', 'canonical_name' => 'gula_pasir', 'category' => 'bumbu', 'default_unit' => 'sdt', 'allergen_tags_json' => [], 'emoji' => '🧂', 'price' => 500, 'price_unit' => 'sdt', 'unit_qty' => 2],
            ['name' => 'Merica bubuk', 'canonical_name' => 'merica_bubuk', 'category' => 'bumbu', 'default_unit' => 'sdt', 'allergen_tags_json' => [], 'emoji' => '🧂', 'price' => 1000, 'price_unit' => 'sdt', 'unit_qty' => 2],
            ['name' => 'Daun bawang', 'canonical_name' => 'daun_bawang', 'category' => 'sayur', 'default_unit' => 'batang', 'allergen_tags_json' => [], 'emoji' => '🌿', 'price' => 1500, 'price_unit' => 'batang', 'unit_qty' => 1],
            ['name' => 'Mie telur', 'canonical_name' => 'mie_telur', 'category' => 'karbohidrat', 'default_unit' => 'gram', 'allergen_tags_json' => ['gluten', 'telur'], 'emoji' => '🍜', 'price' => 5000, 'price_unit' => 'gram', 'unit_qty' => 100],
            ['name' => 'Kacang tanah', 'canonical_name' => 'kacang_tanah', 'category' => 'protein', 'default_unit' => 'gram', 'allergen_tags_json' => ['kacang'], 'emoji' => '🥜', 'price' => 4500, 'price_unit' => 'gram', 'unit_qty' => 100],
        ];

        $ingredients = [];
        foreach ($ingredientsData as $row) {
            $ing = Ingredient::updateOrCreate(
                ['canonical_name' => $row['canonical_name']],
                [
                    'name' => $row['name'],
                    'category' => $row['category'],
                    'default_unit' => $row['default_unit'],
                    'allergen_tags_json' => $row['allergen_tags_json'],
                    'emoji' => $row['emoji'],
                ]
            );
            $ingredients[$row['canonical_name']] = $ing;

            IngredientPrice::updateOrCreate(
                ['ingredient_id' => $ing->id, 'region' => 'Jabodetabek'],
                [
                    'price_amount' => $row['price'],
                    'price_unit' => $row['price_unit'],
                    'unit_quantity' => $row['unit_qty'],
                    'source_name' => 'Dataset Simulasi Internal Tim Porsi',
                    'source_url' => null,
                    'observed_at' => '2026-12-27',
                    'data_status' => 'simulation',
                ]
            );
        }

        // Seed Demo User Pantry (if empty)
        if ($demoUser->pantryItems()->count() === 0) {
            PantryItem::create([
                'user_id' => $demoUser->id,
                'ingredient_id' => $ingredients['telur_ayam']->id,
                'quantity' => 4,
                'unit' => 'butir',
            ]);
            PantryItem::create([
                'user_id' => $demoUser->id,
                'ingredient_id' => $ingredients['tempe']->id,
                'quantity' => 250,
                'unit' => 'gram',
            ]);
            PantryItem::create([
                'user_id' => $demoUser->id,
                'ingredient_id' => $ingredients['beras']->id,
                'quantity' => 1000,
                'unit' => 'gram',
            ]);
        }

        $recipesData = [
            [
                'slug' => 'nasi-telur-kecap-tumis-bayam',
                'name' => 'Nasi Telur Kecap & Tumis Bayam',
                'description' => 'Menu klasik anak kos yang cepat, hemat, dan seimbang dengan protein telur serta sayur bayam.',
                'instructions' => "1. Masak 150g beras menjadi nasi.\n2. Goreng 2 butir telur mata sapi, siram 1 sdm kecap manis dan bawang putih cincang.\n3. Tumis 1 ikat bayam dengan 1 siung bawang putih dan sedikit garam selama 3 menit.",
                'cooking_minutes' => 20,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🍳',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'telur_ayam', 'qty' => 2, 'unit' => 'butir'],
                    ['key' => 'bayam', 'qty' => 1, 'unit' => 'ikat'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'kecap_manis', 'qty' => 1, 'unit' => 'sdm'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'tempe-orek-sederhana-nasi',
                'name' => 'Tempe Orek Manis Sederhana & Nasi',
                'description' => 'Tempe potong dadu dimasak kecap manis dengan bawang merah dan bawang putih, tidak pedas.',
                'instructions' => "1. Masak 150g beras menjadi nasi.\n2. Potong dadu 125g tempe lalu goreng setengah kering.\n3. Tumis bawang merah dan bawang putih, masukkan tempe, 1.5 sdm kecap manis, dan sedikit air hingga meresap.",
                'cooking_minutes' => 20,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🍛',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'tempe', 'qty' => 125, 'unit' => 'gram'],
                    ['key' => 'bawang_merah', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'bawang_putih', 'qty' => 1, 'unit' => 'siung'],
                    ['key' => 'kecap_manis', 'qty' => 1.5, 'unit' => 'sdm'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'tumis-tahu-sayur-nasi',
                'name' => 'Tumis Tahu Sayur & Nasi',
                'description' => 'Tahu putih ditumis bersama wortel dan kol, ringan di perut dan ramah di kantong.',
                'instructions' => "1. Masak 150g beras menjadi nasi.\n2. Potong dadu 2 potong tahu putih, goreng sebentar.\n3. Tumis bawang putih, masukkan 100g wortel iris dan 100g kol, bumbui garam dan merica.",
                'cooking_minutes' => 25,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🥬',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'tahu_putih', 'qty' => 2, 'unit' => 'potong'],
                    ['key' => 'wortel', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'kol', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                    ['key' => 'merica_bubuk', 'qty' => 0.25, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'sup-sayur-telur-hangat',
                'name' => 'Sup Sayur Telur Hangat & Nasi',
                'description' => 'Sup bening dengan wortel, kol, daun bawang, dan telur kocok yang menghangatkan.',
                'instructions' => "1. Masak 150g beras.\n2. Didihkan 400ml air bersama bawang putih geprek.\n3. Masukkan 100g wortel dan 100g kol hingga empuk, tuang 1 butir telur kocok sambil diaduk, taburi daun bawang.",
                'cooking_minutes' => 25,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🍲',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'telur_ayam', 'qty' => 1, 'unit' => 'butir'],
                    ['key' => 'wortel', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'kol', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'daun_bawang', 'qty' => 1, 'unit' => 'batang'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                    ['key' => 'merica_bubuk', 'qty' => 0.25, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'tempe-kecap-tumis-kangkung',
                'name' => 'Tempe Kecap & Tumis Kangkung',
                'description' => 'Perpaduan tempe kecap gurih dan tumis kangkung bawang putih tanpa cabai.',
                'instructions' => "1. Masak 150g beras.\n2. Masak 125g tempe dengan kecap manis dan bawang merah.\n3. Tumis 1 ikat kangkung dengan bawang putih dan sedikit garam selama 3 menit.",
                'cooking_minutes' => 20,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🥘',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'tempe', 'qty' => 125, 'unit' => 'gram'],
                    ['key' => 'kangkung', 'qty' => 1, 'unit' => 'ikat'],
                    ['key' => 'bawang_merah', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'kecap_manis', 'qty' => 1, 'unit' => 'sdm'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'tumis-kangkung-telur-dadar',
                'name' => 'Telur Dadar Daun Bawang & Tumis Kangkung',
                'description' => 'Telur dadar gurih dengan irisan daun bawang ditemani tumis kangkung segar.',
                'instructions' => "1. Masak 150g beras.\n2. Kocok 2 butir telur dengan daun bawang dan garam, dadar hingga matang.\n3. Tumis 1 ikat kangkung dengan bawang putih.",
                'cooking_minutes' => 20,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🍳',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'telur_ayam', 'qty' => 2, 'unit' => 'butir'],
                    ['key' => 'kangkung', 'qty' => 1, 'unit' => 'ikat'],
                    ['key' => 'daun_bawang', 'qty' => 1, 'unit' => 'batang'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'ayam-suwir-kecap-tumis-wortel',
                'name' => 'Ayam Suwir Kecap & Tumis Wortel',
                'description' => 'Dada ayam rebus disuwir lalu ditumis manis gurih dengan kecap dan wortel.',
                'instructions' => "1. Masak 150g beras.\n2. Rebus 150g dada ayam 12 menit lalu suwir.\n3. Tumis bawang merah, bawang putih, ayam suwir, wortel, dan kecap manis.",
                'cooking_minutes' => 30,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'none',
                'emoji' => '🍗',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'dada_ayam', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'wortel', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'bawang_merah', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'kecap_manis', 'qty' => 1.5, 'unit' => 'sdm'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'mie-goreng-sayur-telur',
                'name' => 'Mie Goreng Sayur & Telur',
                'description' => 'Mie telur goreng rumahan dengan kol, wortel, dan telur orak-arik.',
                'instructions' => "1. Rebus 100g mie telur hingga matang, tiriskan.\n2. Orak-arik 1 butir telur, masukkan wortel dan kol.\n3. Masukkan mie, kecap manis, garam, dan merica, aduk rata.",
                'cooking_minutes' => 20,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'mild',
                'emoji' => '🍜',
                'items' => [
                    ['key' => 'mie_telur', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'telur_ayam', 'qty' => 1, 'unit' => 'butir'],
                    ['key' => 'kol', 'qty' => 80, 'unit' => 'gram'],
                    ['key' => 'wortel', 'qty' => 50, 'unit' => 'gram'],
                    ['key' => 'bawang_putih', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'kecap_manis', 'qty' => 1.5, 'unit' => 'sdm'],
                    ['key' => 'minyak_goreng', 'qty' => 2, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'pecel-sayur-bumbu-kacang-tempe',
                'name' => 'Pecel Sayur Bumbu Kacang & Tempe',
                'description' => 'Sayur rebus bayam dan kol disiram bumbu kacang gurih dengan tempe goreng.',
                'instructions' => "1. Masak 150g beras.\n2. Rebus bayam dan kol, tiriskan.\n3. Haluskan kacang tanah sangrai, bawang putih, dan gula pasir, seduh air hangat.\n4. Sajikan dengan tempe goreng.",
                'cooking_minutes' => 25,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'mild',
                'emoji' => '🥗',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'kacang_tanah', 'qty' => 50, 'unit' => 'gram'],
                    ['key' => 'bayam', 'qty' => 1, 'unit' => 'ikat'],
                    ['key' => 'kol', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'tempe', 'qty' => 100, 'unit' => 'gram'],
                    ['key' => 'bawang_putih', 'qty' => 1, 'unit' => 'siung'],
                    ['key' => 'gula_pasir', 'qty' => 1, 'unit' => 'sdt'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
            [
                'slug' => 'lele-goreng-sambal-tomat',
                'name' => 'Lele Goreng & Sambal Tomat',
                'description' => 'Ikan lele goreng renyah disajikan dengan sambal tomat pedas dan nasi hangat.',
                'instructions' => "1. Masak 150g beras.\n2. Lumuri 1 ekor ikan lele dengan garam dan bawang putih, goreng hingga matang.\n3. Ulek cabai merah, tomat, bawang merah, dan garam.",
                'cooking_minutes' => 30,
                'servings' => 1,
                'cuisine_tag' => 'rumahan',
                'spice_level' => 'spicy',
                'emoji' => '🐟',
                'items' => [
                    ['key' => 'beras', 'qty' => 150, 'unit' => 'gram'],
                    ['key' => 'ikan_lele', 'qty' => 1, 'unit' => 'ekor'],
                    ['key' => 'cabai_merah', 'qty' => 3, 'unit' => 'buah'],
                    ['key' => 'tomat', 'qty' => 1, 'unit' => 'buah'],
                    ['key' => 'bawang_merah', 'qty' => 2, 'unit' => 'siung'],
                    ['key' => 'bawang_putih', 'qty' => 1, 'unit' => 'siung'],
                    ['key' => 'minyak_goreng', 'qty' => 3, 'unit' => 'sdm'],
                    ['key' => 'garam', 'qty' => 0.5, 'unit' => 'sdt'],
                ],
            ],
        ];

        foreach ($recipesData as $r) {
            $recipe = Recipe::updateOrCreate(
                ['slug' => $r['slug']],
                [
                    'name' => $r['name'],
                    'description' => $r['description'],
                    'instructions' => $r['instructions'],
                    'cooking_minutes' => $r['cooking_minutes'],
                    'servings' => $r['servings'],
                    'cuisine_tag' => $r['cuisine_tag'],
                    'spice_level' => $r['spice_level'],
                    'emoji' => $r['emoji'],
                    'source' => 'Kurasi Tim Porsi (Dataset MVP)',
                    'is_active' => true,
                ]
            );

            RecipeIngredient::where('recipe_id', $recipe->id)->delete();
            foreach ($r['items'] as $item) {
                RecipeIngredient::create([
                    'recipe_id' => $recipe->id,
                    'ingredient_id' => $ingredients[$item['key']]->id,
                    'quantity' => $item['qty'],
                    'unit' => $item['unit'],
                    'optional' => false,
                ]);
            }
        }
    }
}
