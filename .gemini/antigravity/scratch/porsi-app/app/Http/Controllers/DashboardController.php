<?php

namespace App\Http\Controllers;

use App\Models\MealPlanDraft;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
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

        $pantryItems = $user->pantryItems()->with('ingredient')->latest()->get();
        $latestDraft = $user->mealPlanDrafts()
            ->where('status', MealPlanDraft::STATUS_AWAITING_APPROVAL)
            ->latest()
            ->first();
        $activeMealPlan = $user->mealPlans()->latest('approved_at')->first();
        $latestRun = $user->agentRuns()->latest()->first();

        return view('dashboard', compact(
            'user',
            'preference',
            'pantryItems',
            'latestDraft',
            'activeMealPlan',
            'latestRun'
        ));
    }
}
