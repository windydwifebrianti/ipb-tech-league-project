<?php

namespace App\Http\Controllers;

use App\Models\GroceryListItem;
use App\Models\MealPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroceryListController extends Controller
{
    public function latest(Request $request): View|RedirectResponse
    {
        $plan = $request->user()->mealPlans()->latest('approved_at')->first();
        if (! $plan) {
            return view('grocery-list.empty');
        }

        return redirect()->route('meal-plans.grocery-list', $plan);
    }

    public function show(Request $request, MealPlan $plan): View
    {
        abort_unless($plan->user_id === $request->user()->id, 403);

        $plan->load(['groceryItems.ingredient']);
        $groupedItems = $plan->groceryItems->groupBy(fn ($item) => $item->ingredient->category ?? 'lainnya');

        return view('grocery-list.show', compact('plan', 'groupedItems'));
    }

    public function toggle(Request $request, GroceryListItem $item): RedirectResponse
    {
        $item->load('mealPlan');
        abort_unless($item->mealPlan->user_id === $request->user()->id, 403);

        $item->update([
            'checked_at' => $item->checked_at ? null : now(),
        ]);

        return back();
    }
}
