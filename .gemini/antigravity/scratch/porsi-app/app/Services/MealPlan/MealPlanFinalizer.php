<?php

namespace App\Services\MealPlan;

use App\Models\GroceryListItem;
use App\Models\MealPlan;
use App\Models\MealPlanDraft;
use App\Models\MealPlanItem;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class MealPlanFinalizer
{
    public function __construct(
        private readonly MealPlanCalculator $calculator,
    ) {}

    /**
     * Explicit human-in-the-loop approval and atomic finalization.
     */
    public function approve(MealPlanDraft $draft, User $user, int $expectedVersion): MealPlan
    {
        return DB::transaction(function () use ($draft, $user, $expectedVersion) {
            /** @var MealPlanDraft $locked */
            $locked = MealPlanDraft::with(['items', 'mealPlan'])
                ->where('id', $draft->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->user_id !== $user->id) {
                throw new AuthorizationException('Anda tidak memiliki izin untuk menyetujui draf ini.');
            }

            // Idempotency: if already committed, return existing final plan
            if ($locked->status === MealPlanDraft::STATUS_COMMITTED && $locked->mealPlan) {
                return $locked->mealPlan;
            }

            if ($locked->version !== $expectedVersion) {
                throw new DomainException("Versi draf sudah berubah (diharapkan v{$expectedVersion}, saat ini v{$locked->version}). Muat ulang halaman sebelum menyetujui.");
            }

            if ($locked->status !== MealPlanDraft::STATUS_AWAITING_APPROVAL) {
                throw new DomainException("Draf tidak dapat disetujui karena status saat ini adalah '{$locked->status}'.");
            }

            if ($locked->mealPlan) {
                return $locked->mealPlan;
            }

            $prefs = $user->preference()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'budget_amount' => $locked->budget_amount ?: 150000,
                    'period_days' => 5,
                    'servings' => 1,
                    'max_cooking_minutes' => 30,
                ]
            );

            $schedule = $locked->items->map(fn ($item) => [
                'day_number' => $item->day_number,
                'recipe_id' => $item->recipe_id,
                'servings' => $item->servings,
            ])->all();

            $reqResult = $this->calculator->calculateGroceryRequirements($schedule, $user->id);
            $costResult = $this->calculator->calculatePlanCost($reqResult['requirements']);
            $validation = $this->calculator->validatePlanConstraints(
                $schedule,
                $costResult,
                $prefs,
                $locked->budget_amount ?: null,
                $locked->request_json['period_days'] ?? null,
                $locked->request_json['max_cooking_minutes'] ?? null,
                (bool) ($locked->request_json['avoid_spicy'] ?? false)
            );

            if (! $validation['valid']) {
                throw new DomainException('Validasi akhir gagal: ' . implode(' ', $validation['violations']));
            }

            $locked->update(['status' => MealPlanDraft::STATUS_APPROVED]);

            $mealPlan = MealPlan::create([
                'user_id' => $user->id,
                'source_draft_id' => $locked->id,
                'title' => 'Meal Plan ' . ($locked->request_json['period_days'] ?? $prefs->period_days) . ' Hari (v' . $locked->version . ')',
                'period_days' => (int) ($locked->request_json['period_days'] ?? $prefs->period_days),
                'servings' => (int) ($locked->request_json['servings'] ?? $prefs->servings),
                'budget_amount' => $locked->budget_amount,
                'estimated_total' => $costResult['estimated_total'],
                'price_data_status' => $costResult['price_data_status'],
                'approved_at' => now(),
            ]);

            foreach ($locked->items as $draftItem) {
                MealPlanItem::create([
                    'meal_plan_id' => $mealPlan->id,
                    'day_number' => $draftItem->day_number,
                    'recipe_id' => $draftItem->recipe_id,
                    'servings' => $draftItem->servings,
                    'notes' => $draftItem->notes,
                ]);
            }

            foreach ($costResult['items'] as $groceryItem) {
                GroceryListItem::create([
                    'meal_plan_id' => $mealPlan->id,
                    'ingredient_id' => $groceryItem['ingredient_id'],
                    'quantity' => $groceryItem['net_quantity'],
                    'unit' => $groceryItem['unit'],
                    'estimated_price' => $groceryItem['estimated_price'],
                    'price_status' => $groceryItem['price_status'],
                    'source_name' => $groceryItem['source_name'],
                    'observed_at' => $groceryItem['observed_at'],
                ]);
            }

            $locked->update(['status' => MealPlanDraft::STATUS_COMMITTED]);

            return $mealPlan;
        });
    }

    public function reject(MealPlanDraft $draft, User $user): MealPlanDraft
    {
        if ($draft->user_id !== $user->id) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk menolak draf ini.');
        }

        if ($draft->status !== MealPlanDraft::STATUS_AWAITING_APPROVAL) {
            throw new DomainException("Hanya draf berstatus awaiting_approval yang dapat ditolak.");
        }

        $draft->update(['status' => MealPlanDraft::STATUS_REJECTED]);

        return $draft;
    }
}
