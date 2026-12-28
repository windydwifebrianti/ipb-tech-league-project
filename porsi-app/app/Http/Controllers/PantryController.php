<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\PantryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PantryController extends Controller
{
    public const SUPPORTED_UNITS = ['gram', 'butir', 'potong', 'ekor', 'ikat', 'buah', 'siung', 'sdm', 'sdt', 'batang'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $query = $request->user()->pantryItems()->with('ingredient')->latest();

        if ($search !== '') {
            $query->whereHas('ingredient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $pantryItems = $query->get();
        $ingredients = Ingredient::orderBy('name')->get();
        $units = self::SUPPORTED_UNITS;

        return view('pantry.index', compact('pantryItems', 'ingredients', 'units', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'unit' => ['required', 'string', 'in:' . implode(',', self::SUPPORTED_UNITS)],
            'expires_at' => ['nullable', 'date'],
        ]);

        PantryItem::create([
            'user_id' => $request->user()->id,
            'ingredient_id' => (int) $validated['ingredient_id'],
            'quantity' => (float) $validated['quantity'],
            'unit' => $validated['unit'],
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return redirect()->route('pantry.index')->with('status', 'Bahan berhasil ditambahkan ke pantry.');
    }

    public function update(Request $request, PantryItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'unit' => ['required', 'string', 'in:' . implode(',', self::SUPPORTED_UNITS)],
            'expires_at' => ['nullable', 'date'],
        ]);

        $item->update($validated);

        return redirect()->route('pantry.index')->with('status', 'Stok pantry diperbarui.');
    }

    public function destroy(Request $request, PantryItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->delete();

        return redirect()->route('pantry.index')->with('status', 'Bahan dihapus dari pantry.');
    }
}
