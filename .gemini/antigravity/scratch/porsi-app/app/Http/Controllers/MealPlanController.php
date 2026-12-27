<?php

namespace App\Http\Controllers;

use App\Models\MealPlan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MealPlanController extends Controller
{
    public function index(Request $request): View
    {
        $mealPlans = $request->user()->mealPlans()->latest('approved_at')->get();
        $drafts = $request->user()->mealPlanDrafts()->latest()->limit(10)->get();

        return view('meal-plans.index', compact('mealPlans', 'drafts'));
    }

    public function show(Request $request, MealPlan $plan): View
    {
        abort_unless($plan->user_id === $request->user()->id, 403);

        $plan->load(['items.recipe.ingredients.ingredient', 'groceryItems.ingredient', 'sourceDraft']);

        return view('meal-plans.show', compact('plan'));
    }
}
