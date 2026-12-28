<?php

namespace App\Http\Controllers;

use App\Models\MealPlanDraft;
use App\Services\Agent\AgentOrchestrator;
use App\Services\MealPlan\MealPlanFinalizer;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MealPlanDraftController extends Controller
{
    public function show(Request $request, MealPlanDraft $draft): View
    {
        abort_unless($draft->user_id === $request->user()->id, 403);

        $draft->load(['items.recipe.ingredients.ingredient', 'agentRun.toolCalls', 'mealPlan']);

        return view('meal-plan-drafts.show', compact('draft'));
    }

    public function approve(Request $request, MealPlanDraft $draft, MealPlanFinalizer $finalizer): RedirectResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $mealPlan = $finalizer->approve($draft, $request->user(), (int) $validated['version']);

            return redirect()
                ->route('meal-plans.show', $mealPlan)
                ->with('status', 'Meal plan dan grocery list final berhasil disetujui dan disimpan.');
        } catch (DomainException $e) {
            return redirect()
                ->route('meal-plan-drafts.show', $draft)
                ->with('error', $e->getMessage());
        }
    }

    public function revise(Request $request, MealPlanDraft $draft, AgentOrchestrator $orchestrator): RedirectResponse
    {
        abort_unless($draft->user_id === $request->user()->id, 403);

        if ($draft->status !== MealPlanDraft::STATUS_AWAITING_APPROVAL) {
            return redirect()
                ->route('meal-plan-drafts.show', $draft)
                ->with('error', 'Hanya draf berstatus menunggu persetujuan yang dapat direvisi.');
        }

        $validated = $request->validate([
            'revision_instruction' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $params = $draft->request_json ?? [];
        $params['instruction'] = $validated['revision_instruction'];
        $params['revision_instruction'] = $validated['revision_instruction'];

        $run = $orchestrator->run($request->user(), $params, $draft);

        return redirect()->route('agent-runs.show', $run);
    }

    public function reject(Request $request, MealPlanDraft $draft, MealPlanFinalizer $finalizer): RedirectResponse
    {
        try {
            $finalizer->reject($draft, $request->user());

            return redirect()
                ->route('dashboard')
                ->with('status', 'Draf meal plan ditolak. Tidak ada rencana final yang disimpan.');
        } catch (DomainException $e) {
            return redirect()
                ->route('meal-plan-drafts.show', $draft)
                ->with('error', $e->getMessage());
        }
    }
}
