<?php

namespace Tests\Feature;

use App\Models\AgentRun;
use App\Models\Ingredient;
use App\Models\IngredientPrice;
use App\Models\MealPlan;
use App\Models\MealPlanDraft;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Agent\LlmProviderException;
use App\Services\Agent\LlmProviderInterface;
use App\Services\MealPlan\MealPlanCalculator;
use Database\Seeders\PorsiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PorsiMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PorsiSeeder::class);
    }

    public function test_demo_user_can_login_and_update_profile_and_pantry(): void
    {
        $this->post('/demo-login')->assertRedirect('/dashboard');

        $this->put('/profile', [
            'budget_amount' => 175000,
            'period_days' => 5,
            'servings' => 1,
            'max_cooking_minutes' => 30,
            'preferences_text' => 'masakan rumahan, tidak pedas',
            'allergens_text' => 'kacang',
        ])->assertRedirect('/profile');

        $user = User::where('email', 'demo@porsi.local')->firstOrFail();
        $this->assertSame(175000, $user->preference->budget_amount);
        $this->assertSame(['kacang'], $user->preference->allergens_json);

        $bayam = Ingredient::where('canonical_name', 'bayam')->firstOrFail();
        $this->post('/pantry', [
            'ingredient_id' => $bayam->id,
            'quantity' => 2,
            'unit' => 'ikat',
        ])->assertRedirect('/pantry');

        $this->assertDatabaseHas('pantry_items', [
            'user_id' => $user->id,
            'ingredient_id' => $bayam->id,
            'quantity' => 2,
        ]);
    }

    public function test_calculator_subtracts_pantry_and_enforces_allergen_and_missing_price(): void
    {
        $user = User::where('email', 'demo@porsi.local')->firstOrFail();
        $user->preference->update(['allergens_json' => ['kacang']]);

        $pecel = Recipe::where('slug', 'pecel-sayur-bumbu-kacang-tempe')->firstOrFail();
        $telurMenu = Recipe::where('slug', 'nasi-telur-kecap-tumis-bayam')->firstOrFail();

        $calculator = app(MealPlanCalculator::class);

        // Pantry has 4 butir telur, 1000g beras -> nasi-telur-kecap uses 2 telur, 150g beras -> net 0 for both!
        $req = $calculator->calculateGroceryRequirements([
            ['recipe_id' => $telurMenu->id, 'servings' => 1],
        ], $user->id);

        $telurItem = collect($req['requirements'])->firstWhere('name', 'Telur ayam');
        $this->assertSame(0.0, $telurItem['net_quantity']);

        // Remove price for bayam to test missing price handling
        $bayam = Ingredient::where('canonical_name', 'bayam')->firstOrFail();
        IngredientPrice::where('ingredient_id', $bayam->id)->delete();

        $cost = $calculator->calculatePlanCost($req['requirements']);
        $this->assertSame('missing', $cost['price_data_status']);
        $this->assertNotEmpty($cost['missing_prices']);

        // Allergen validation must reject pecel when user has 'kacang' allergy
        $validation = $calculator->validatePlanConstraints([
            ['day_number' => 1, 'recipe_id' => $pecel->id, 'servings' => 1],
        ], $cost, $user->preference, 150000, 1, 30);

        $this->assertFalse($validation['valid']);
        $this->assertStringContainsString('kacang', implode(' ', $validation['violations']));
    }

    public function test_agent_orchestrator_runs_tool_loop_and_saves_awaiting_approval_draft(): void
    {
        $recipes = Recipe::where('spice_level', 'none')->take(5)->get();
        $schedule = $recipes->values()->map(fn ($r, $i) => [
            'day_number' => $i + 1,
            'recipe_id' => $r->id,
            'servings' => 1,
        ])->all();

        $mockProvider = new class($schedule) implements LlmProviderInterface {
            private int $turn = 0;

            public function __construct(private readonly array $schedule) {}

            public function chatCompletions(array $messages, array $tools, string $sessionId): array
            {
                $this->turn++;
                if ($this->turn === 1) {
                    return [
                        'content' => null,
                        'tool_calls' => [
                            ['id' => 'tc_1', 'name' => 'get_user_preferences', 'arguments' => []],
                            ['id' => 'tc_2', 'name' => 'get_pantry_inventory', 'arguments' => []],
                            ['id' => 'tc_3', 'name' => 'search_recipes', 'arguments' => ['max_cooking_minutes' => 30, 'avoid_spicy' => true]],
                        ],
                        'raw_assistant_message' => ['role' => 'assistant', 'tool_calls' => [['id' => 'tc_1', 'type' => 'function', 'function' => ['name' => 'get_user_preferences', 'arguments' => '{}']]]],
                        'model' => 'mock-opencode-go-model',
                        'usage' => [],
                        'finish_reason' => 'tool_calls',
                    ];
                }

                if ($this->turn === 2) {
                    return [
                        'content' => null,
                        'tool_calls' => [
                            ['id' => 'tc_4', 'name' => 'save_meal_plan_draft', 'arguments' => ['schedule' => $this->schedule, 'rationale' => 'Menu hemat 5 hari']],
                        ],
                        'raw_assistant_message' => ['role' => 'assistant', 'tool_calls' => [['id' => 'tc_4', 'type' => 'function', 'function' => ['name' => 'save_meal_plan_draft', 'arguments' => '{}']]]],
                        'model' => 'mock-opencode-go-model',
                        'usage' => [],
                        'finish_reason' => 'tool_calls',
                    ];
                }

                return [
                    'content' => 'Selesai.',
                    'tool_calls' => [],
                    'raw_assistant_message' => ['role' => 'assistant', 'content' => 'Selesai.'],
                    'model' => 'mock-opencode-go-model',
                    'usage' => [],
                    'finish_reason' => 'stop',
                ];
            }
        };

        $this->app->instance(LlmProviderInterface::class, $mockProvider);

        $this->post('/demo-login');
        $response = $this->post('/meal-plans/agent-runs', [
            'budget_amount' => 150000,
            'period_days' => 5,
            'servings' => 1,
            'max_cooking_minutes' => 30,
            'avoid_spicy' => 1,
            'instruction' => 'Buat menu 5 hari hemat untuk anak kos.',
        ]);

        $run = AgentRun::latest()->firstOrFail();
        $response->assertRedirect(route('agent-runs.show', $run));

        $this->assertSame('completed', $run->status);
        $this->assertCount(4, $run->toolCalls);

        $draft = MealPlanDraft::where('agent_run_id', $run->id)->firstOrFail();
        $this->assertSame(MealPlanDraft::STATUS_AWAITING_APPROVAL, $draft->status);
        $this->assertSame(0, MealPlan::count());

        // Approve draft
        $this->post("/meal-plan-drafts/{$draft->id}/approve", ['version' => $draft->version])
            ->assertRedirect();

        $this->assertSame(1, MealPlan::count());
        $this->assertSame(MealPlanDraft::STATUS_COMMITTED, $draft->fresh()->status);

        // Idempotent second approve should not duplicate MealPlan
        $this->post("/meal-plan-drafts/{$draft->id}/approve", ['version' => $draft->version]);
        $this->assertSame(1, MealPlan::count());
    }

    public function test_missing_opencode_go_config_marks_run_failed_without_fake_draft(): void
    {
        config(['services.opencode_go.key' => '', 'services.opencode_go.model' => '']);

        $this->post('/demo-login');
        $this->post('/meal-plans/agent-runs', [
            'budget_amount' => 150000,
            'period_days' => 5,
            'servings' => 1,
            'max_cooking_minutes' => 30,
            'instruction' => 'Buat menu 5 hari hemat.',
        ]);

        $run = AgentRun::latest()->firstOrFail();
        $this->assertSame('failed', $run->status);
        $this->assertSame('OPENCODE_GO_NOT_CONFIGURED', $run->error_code);
        $this->assertSame(0, MealPlanDraft::count());
        $this->assertSame(0, MealPlan::count());
    }

    public function test_reject_draft_prevents_finalization_and_stale_version_is_blocked(): void
    {
        $user = User::where('email', 'demo@porsi.local')->firstOrFail();
        $recipes = Recipe::where('spice_level', 'none')->take(5)->get();

        $draft = MealPlanDraft::create([
            'user_id' => $user->id,
            'version' => 2,
            'status' => MealPlanDraft::STATUS_AWAITING_APPROVAL,
            'request_json' => ['period_days' => 5, 'servings' => 1, 'max_cooking_minutes' => 30, 'avoid_spicy' => true],
            'estimated_total' => 60000,
            'budget_amount' => 150000,
            'price_data_status' => 'simulation',
        ]);

        foreach ($recipes->values() as $idx => $r) {
            $draft->items()->create([
                'day_number' => $idx + 1,
                'recipe_id' => $r->id,
                'servings' => 1,
            ]);
        }

        $this->actingAs($user);

        // Stale version v1 should fail
        $this->post("/meal-plan-drafts/{$draft->id}/approve", ['version' => 1])
            ->assertRedirect(route('meal-plan-drafts.show', $draft))
            ->assertSessionHas('error');

        $this->assertSame(0, MealPlan::count());

        // Reject draft
        $this->post("/meal-plan-drafts/{$draft->id}/reject")
            ->assertRedirect(route('dashboard'));

        $this->assertSame(MealPlanDraft::STATUS_REJECTED, $draft->fresh()->status);
        $this->assertSame(0, MealPlan::count());
    }
}
