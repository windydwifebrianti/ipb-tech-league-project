<?php

namespace App\Http\Controllers;

use App\Models\AgentRun;
use App\Services\Agent\AgentOrchestrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MealPlanAgentController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();
        $preference = $user->preference()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'budget_amount' => 150000,
                'period_days' => 5,
                'servings' => 1,
                'preferences_json' => ['masakan rumahan', 'tidak pedas'],
                'allergens_json' => [],
                'max_cooking_minutes' => 30,
            ]
        );
        $pantryItems = $user->pantryItems()->with('ingredient')->get();

        return view('meal-plans.create', compact('preference', 'pantryItems'));
    }

    public function store(Request $request, AgentOrchestrator $orchestrator): RedirectResponse
    {
        $validated = $request->validate([
            'budget_amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'period_days' => ['required', 'integer', 'min:1', 'max:14'],
            'servings' => ['required', 'integer', 'min:1', 'max:5'],
            'max_cooking_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'avoid_spicy' => ['nullable', 'boolean'],
            'instruction' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $run = $orchestrator->run($request->user(), [
            'budget_amount' => (int) $validated['budget_amount'],
            'period_days' => (int) $validated['period_days'],
            'servings' => (int) $validated['servings'],
            'max_cooking_minutes' => (int) $validated['max_cooking_minutes'],
            'avoid_spicy' => (bool) ($validated['avoid_spicy'] ?? false),
            'instruction' => $validated['instruction'],
        ]);

        return redirect()->route('agent-runs.show', $run);
    }

    public function show(Request $request, AgentRun $run): View
    {
        abort_unless($run->user_id === $request->user()->id, 403);

        $run->load(['conversation', 'toolCalls', 'draft']);

        return view('agent-runs.show', compact('run'));
    }
}
