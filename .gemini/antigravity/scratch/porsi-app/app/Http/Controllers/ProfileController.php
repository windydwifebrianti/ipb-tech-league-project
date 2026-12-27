<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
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

        return view('profile.edit', compact('user', 'preference'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'budget_amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'period_days' => ['required', 'integer', 'min:1', 'max:14'],
            'servings' => ['required', 'integer', 'min:1', 'max:5'],
            'max_cooking_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'preferences_text' => ['nullable', 'string', 'max:500'],
            'allergens_text' => ['nullable', 'string', 'max:500'],
        ]);

        $preferences = collect(explode(',', (string) ($validated['preferences_text'] ?? '')))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        $allergens = collect(explode(',', (string) ($validated['allergens_text'] ?? '')))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        $request->user()->preference()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'budget_amount' => (int) $validated['budget_amount'],
                'period_days' => (int) $validated['period_days'],
                'servings' => (int) $validated['servings'],
                'max_cooking_minutes' => (int) $validated['max_cooking_minutes'],
                'preferences_json' => $preferences,
                'allergens_json' => $allergens,
            ]
        );

        return redirect()->route('profile.edit')->with('status', 'Preferensi dan batasan berhasil disimpan.');
    }
}
