<?php

namespace App\Services\Agent;

use App\Models\AgentRun;
use App\Models\AgentToolCall;
use App\Models\IngredientPrice;
use App\Models\MealPlanDraft;
use App\Models\MealPlanDraftItem;
use App\Models\PantryItem;
use App\Models\Recipe;
use App\Models\User;
use App\Models\UserPreference;
use App\Services\MealPlan\MealPlanCalculator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class ToolDispatcher
{
    public const ALLOWED_TOOLS = [
        'get_user_preferences',
        'get_pantry_inventory',
        'search_recipes',
        'get_ingredient_prices',
        'calculate_grocery_requirements',
        'calculate_plan_cost',
        'validate_plan_constraints',
        'save_meal_plan_draft',
    ];

    public function __construct(
        private readonly MealPlanCalculator $calculator,
    ) {}

    /**
     * OpenAI-compatible function tool definitions.
     * Note: approve/finalize is intentionally NOT exposed to the LLM.
     */
    public function toolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_user_preferences',
                    'description' => 'Membaca profil anggaran, periode hari, jumlah porsi, preferensi makanan, alergi/pantangan, dan batas waktu memasak pengguna yang sedang login.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => (object) [],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_pantry_inventory',
                    'description' => 'Membaca daftar stok bahan makanan yang sudah dimiliki pengguna di pantry.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => (object) [],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_recipes',
                    'description' => 'Mencari resep di katalog internal. Backend otomatis memfilter alergi/pantangan pengguna sebagai hard constraint.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'max_cooking_minutes' => ['type' => 'integer', 'description' => 'Batas waktu memasak maksimal dalam menit.'],
                            'avoid_spicy' => ['type' => 'boolean', 'description' => 'True jika menghindari makanan pedas.'],
                            'keyword' => ['type' => 'string', 'description' => 'Kata kunci opsional nama/bahan resep.'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_ingredient_prices',
                    'description' => 'Mengambil data harga bahan dari dataset internal beserta sumber, tanggal, dan status data (simulation/curated/open_data/missing).',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'ingredient_ids' => [
                                'type' => 'array',
                                'items' => ['type' => 'integer'],
                                'description' => 'Daftar ID bahan yang ingin dicek harganya.',
                            ],
                            'region' => ['type' => 'string', 'description' => 'Wilayah harga, default Jabodetabek.'],
                        ],
                        'required' => ['ingredient_ids'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'calculate_grocery_requirements',
                    'description' => 'Menghitung total kebutuhan bahan dari resep terpilih lalu mengurangi stok pantry pengguna secara deterministik.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'selections' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'recipe_id' => ['type' => 'integer'],
                                        'servings' => ['type' => 'integer'],
                                    ],
                                    'required' => ['recipe_id'],
                                ],
                            ],
                        ],
                        'required' => ['selections'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'calculate_plan_cost',
                    'description' => 'Menghitung total estimasi biaya belanja secara deterministik berdasarkan requirements dari calculate_grocery_requirements.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'requirements' => [
                                'type' => 'array',
                                'items' => ['type' => 'object'],
                                'description' => 'Array requirements hasil dari calculate_grocery_requirements.',
                            ],
                            'region' => ['type' => 'string'],
                        ],
                        'required' => ['requirements'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'validate_plan_constraints',
                    'description' => 'Memvalidasi jadwal menu terhadap jumlah hari, batas waktu masak, alergi/pantangan, dan batas anggaran.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'schedule' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'day_number' => ['type' => 'integer'],
                                        'recipe_id' => ['type' => 'integer'],
                                        'servings' => ['type' => 'integer'],
                                    ],
                                    'required' => ['day_number', 'recipe_id'],
                                ],
                            ],
                            'avoid_spicy' => ['type' => 'boolean'],
                        ],
                        'required' => ['schedule'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'save_meal_plan_draft',
                    'description' => 'Menyimpan draf meal plan berstatus awaiting_approval untuk ditinjau pengguna. Tidak memfinalisasi rencana.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'schedule' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'day_number' => ['type' => 'integer'],
                                        'recipe_id' => ['type' => 'integer'],
                                        'servings' => ['type' => 'integer'],
                                        'notes' => ['type' => 'string'],
                                    ],
                                    'required' => ['day_number', 'recipe_id'],
                                ],
                            ],
                            'rationale' => ['type' => 'string', 'description' => 'Ringkasan alasan pemilihan menu.'],
                        ],
                        'required' => ['schedule'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Execute an allowlisted tool with authenticated user context and record audit log.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $runContext
     * @return array<string, mixed>
     */
    public function dispatch(
        string $toolName,
        array $arguments,
        User $user,
        AgentRun $run,
        array $runContext = []
    ): array {
        $log = AgentToolCall::create([
            'agent_run_id' => $run->id,
            'tool_name' => $toolName,
            'status' => 'running',
            'input_summary' => $this->sanitizeSummary($arguments),
            'started_at' => now(),
        ]);

        try {
            if (! in_array($toolName, self::ALLOWED_TOOLS, true)) {
                throw new InvalidArgumentException("Tool '{$toolName}' tidak terdaftar dalam allowlist.");
            }

            $result = match ($toolName) {
                'get_user_preferences' => $this->handleGetUserPreferences($user, $runContext),
                'get_pantry_inventory' => $this->handleGetPantryInventory($user),
                'search_recipes' => $this->handleSearchRecipes($user, $arguments, $runContext),
                'get_ingredient_prices' => $this->handleGetIngredientPrices($arguments),
                'calculate_grocery_requirements' => $this->handleCalculateGroceryRequirements($user, $arguments),
                'calculate_plan_cost' => $this->handleCalculatePlanCost($arguments),
                'validate_plan_constraints' => $this->handleValidatePlanConstraints($user, $arguments, $runContext),
                'save_meal_plan_draft' => $this->handleSaveMealPlanDraft($user, $run, $arguments, $runContext),
            };

            $log->update([
                'status' => 'succeeded',
                'output_summary' => $this->sanitizeSummary($result),
                'finished_at' => now(),
            ]);

            return $result;
        } catch (Throwable $e) {
            $errorPayload = [
                'error' => true,
                'message' => $e->getMessage(),
            ];

            $log->update([
                'status' => 'failed',
                'output_summary' => $errorPayload,
                'finished_at' => now(),
            ]);

            return $errorPayload;
        }
    }

    private function handleGetUserPreferences(User $user, array $runContext): array
    {
        $prefs = $this->getOrCreatePreferences($user);

        return [
            'budget_amount' => (int) ($runContext['budget_amount'] ?? $prefs->budget_amount),
            'period_days' => (int) ($runContext['period_days'] ?? $prefs->period_days),
            'servings' => (int) ($runContext['servings'] ?? $prefs->servings),
            'max_cooking_minutes' => (int) ($runContext['max_cooking_minutes'] ?? $prefs->max_cooking_minutes),
            'preferences' => $prefs->preferences_json ?? [],
            'allergens' => $prefs->allergens_json ?? [],
        ];
    }

    private function handleGetPantryInventory(User $user): array
    {
        $items = PantryItem::with('ingredient')
            ->where('user_id', $user->id)
            ->get()
            ->map(fn (PantryItem $item) => [
                'pantry_item_id' => $item->id,
                'ingredient_id' => $item->ingredient_id,
                'name' => $item->ingredient->name,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'expires_at' => $item->expires_at?->toDateString(),
            ])
            ->values()
            ->all();

        return [
            'count' => count($items),
            'items' => $items,
        ];
    }

    private function handleSearchRecipes(User $user, array $arguments, array $runContext): array
    {
        $prefs = $this->getOrCreatePreferences($user);
        $maxMinutes = (int) ($arguments['max_cooking_minutes'] ?? $runContext['max_cooking_minutes'] ?? $prefs->max_cooking_minutes);
        $avoidSpicy = (bool) ($arguments['avoid_spicy'] ?? $runContext['avoid_spicy'] ?? false);
        $keyword = trim((string) ($arguments['keyword'] ?? ''));

        $allergens = array_map(
            fn ($a) => mb_strtolower(trim((string) $a)),
            $prefs->allergens_json ?? []
        );
        $allergens = array_values(array_filter($allergens));

        $query = Recipe::with('ingredients.ingredient')
            ->where('is_active', true)
            ->where('cooking_minutes', '<=', $maxMinutes);

        if ($avoidSpicy) {
            $query->where('spice_level', '!=', 'spicy');
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $recipes = $query->get()->filter(function (Recipe $recipe) use ($allergens) {
            if (empty($allergens)) {
                return true;
            }
            foreach ($recipe->ingredients as $ri) {
                $tags = array_map('mb_strtolower', $ri->ingredient->allergen_tags_json ?? []);
                $ingName = mb_strtolower($ri->ingredient->name);
                foreach ($allergens as $allergen) {
                    if (in_array($allergen, $tags, true) || str_contains($ingName, $allergen)) {
                        return false;
                    }
                }
            }
            return true;
        });

        $mapped = $recipes->map(fn (Recipe $r) => [
            'recipe_id' => $r->id,
            'name' => $r->name,
            'cooking_minutes' => $r->cooking_minutes,
            'servings' => $r->servings,
            'spice_level' => $r->spice_level,
            'ingredients' => $r->ingredients->map(fn ($ri) => [
                'ingredient_id' => $ri->ingredient_id,
                'name' => $ri->ingredient->name,
                'quantity' => $ri->quantity,
                'unit' => $ri->unit,
            ])->values()->all(),
        ])->values()->all();

        return [
            'count' => count($mapped),
            'recipes' => $mapped,
        ];
    }

    private function handleGetIngredientPrices(array $arguments): array
    {
        $ids = array_map('intval', $arguments['ingredient_ids'] ?? []);
        $region = (string) ($arguments['region'] ?? 'Jabodetabek');

        $prices = IngredientPrice::with('ingredient')
            ->whereIn('ingredient_id', $ids)
            ->where('region', $region)
            ->get()
            ->keyBy('ingredient_id');

        $results = [];
        foreach (array_unique($ids) as $id) {
            $p = $prices->get($id);
            if (! $p) {
                $results[] = [
                    'ingredient_id' => $id,
                    'data_status' => 'missing',
                    'price_amount' => null,
                ];
                continue;
            }
            $results[] = [
                'ingredient_id' => $id,
                'name' => $p->ingredient->name,
                'price_amount' => $p->price_amount,
                'unit_quantity' => $p->unit_quantity,
                'price_unit' => $p->price_unit,
                'source_name' => $p->source_name,
                'observed_at' => $p->observed_at?->toDateString(),
                'data_status' => $p->data_status,
            ];
        }

        return ['region' => $region, 'prices' => $results];
    }

    private function handleCalculateGroceryRequirements(User $user, array $arguments): array
    {
        $selections = $arguments['selections'] ?? [];
        if (! is_array($selections) || empty($selections)) {
            throw new InvalidArgumentException('Parameter selections wajib berisi minimal satu resep.');
        }

        return $this->calculator->calculateGroceryRequirements($selections, $user->id);
    }

    private function handleCalculatePlanCost(array $arguments): array
    {
        $requirements = $arguments['requirements'] ?? [];
        $region = (string) ($arguments['region'] ?? 'Jabodetabek');

        return $this->calculator->calculatePlanCost($requirements, $region);
    }

    private function handleValidatePlanConstraints(User $user, array $arguments, array $runContext): array
    {
        $schedule = $arguments['schedule'] ?? [];
        $prefs = $this->getOrCreatePreferences($user);

        $reqResult = $this->calculator->calculateGroceryRequirements($schedule, $user->id);
        $costResult = $this->calculator->calculatePlanCost($reqResult['requirements']);

        return $this->calculator->validatePlanConstraints(
            $schedule,
            $costResult,
            $prefs,
            $runContext['budget_amount'] ?? null,
            $runContext['period_days'] ?? null,
            $runContext['max_cooking_minutes'] ?? null,
            (bool) ($arguments['avoid_spicy'] ?? $runContext['avoid_spicy'] ?? false)
        );
    }

    private function handleSaveMealPlanDraft(User $user, AgentRun $run, array $arguments, array $runContext): array
    {
        $schedule = $arguments['schedule'] ?? [];
        if (! is_array($schedule) || empty($schedule)) {
            throw new InvalidArgumentException('Schedule tidak boleh kosong saat menyimpan draf.');
        }

        $prefs = $this->getOrCreatePreferences($user);
        $reqResult = $this->calculator->calculateGroceryRequirements($schedule, $user->id);
        $costResult = $this->calculator->calculatePlanCost($reqResult['requirements']);
        $validation = $this->calculator->validatePlanConstraints(
            $schedule,
            $costResult,
            $prefs,
            $runContext['budget_amount'] ?? null,
            $runContext['period_days'] ?? null,
            $runContext['max_cooking_minutes'] ?? null,
            (bool) ($runContext['avoid_spicy'] ?? false)
        );

        if (! $validation['valid']) {
            return [
                'saved' => false,
                'reason' => 'Draf melanggar batasan dan tidak dapat disimpan.',
                'violations' => $validation['violations'],
            ];
        }

        $parentDraftId = $runContext['parent_draft_id'] ?? null;
        $version = 1;
        if ($parentDraftId) {
            $parent = MealPlanDraft::where('id', $parentDraftId)->where('user_id', $user->id)->first();
            if ($parent) {
                $version = $parent->version + 1;
            }
        }

        $draft = DB::transaction(function () use ($user, $run, $parentDraftId, $version, $runContext, $arguments, $reqResult, $costResult, $validation, $schedule) {
            $draft = MealPlanDraft::create([
                'user_id' => $user->id,
                'agent_run_id' => $run->id,
                'parent_draft_id' => $parentDraftId,
                'version' => $version,
                'status' => MealPlanDraft::STATUS_AWAITING_APPROVAL,
                'request_json' => $runContext,
                'summary_json' => [
                    'rationale' => (string) ($arguments['rationale'] ?? 'Disusun sesuai anggaran dan stok pantry.'),
                    'pantry_used' => $reqResult['pantry_used_summary'],
                    'unsupported_conversions' => $reqResult['unsupported_conversions'],
                ],
                'grocery_breakdown_json' => $costResult['items'],
                'estimated_total' => $costResult['estimated_total'],
                'budget_amount' => $validation['budget_amount'],
                'price_data_status' => $costResult['price_data_status'],
                'warnings_json' => $validation['warnings'],
            ]);

            foreach ($schedule as $entry) {
                MealPlanDraftItem::create([
                    'draft_id' => $draft->id,
                    'day_number' => (int) $entry['day_number'],
                    'recipe_id' => (int) $entry['recipe_id'],
                    'servings' => (int) ($entry['servings'] ?? $runContext['servings'] ?? 1),
                    'notes' => isset($entry['notes']) ? (string) $entry['notes'] : null,
                ]);
            }

            return $draft;
        });

        return [
            'saved' => true,
            'draft_id' => $draft->id,
            'version' => $draft->version,
            'status' => $draft->status,
            'estimated_total' => $draft->estimated_total,
            'budget_amount' => $draft->budget_amount,
            'price_data_status' => $draft->price_data_status,
            'warnings' => $draft->warnings_json,
        ];
    }

    private function getOrCreatePreferences(User $user): UserPreference
    {
        return $user->preference()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'budget_amount' => 150000,
                'period_days' => 5,
                'servings' => 1,
                'preferences_json' => ['masakan rumahan'],
                'allergens_json' => [],
                'max_cooking_minutes' => 30,
            ]
        );
    }

    private function sanitizeSummary(array $data): array
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($json !== false && strlen($json) > 4000) {
            return ['_truncated' => true, 'preview' => mb_substr($json, 0, 1200)];
        }

        return $data;
    }
}
