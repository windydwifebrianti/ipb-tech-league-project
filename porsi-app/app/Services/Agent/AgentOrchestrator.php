<?php

namespace App\Services\Agent;

use App\Models\AgentConversation;
use App\Models\AgentRun;
use App\Models\MealPlanDraft;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class AgentOrchestrator
{
    public function __construct(
        private readonly LlmProviderInterface $provider,
        private readonly ToolDispatcher $dispatcher,
    ) {}

    /**
     * Execute an agentic meal-planning workflow via the configured LLM provider.
     */
    public function run(User $user, array $requestParams, ?MealPlanDraft $parentDraft = null): AgentRun
    {
        $conversation = AgentConversation::create([
            'user_id' => $user->id,
            'provider_session_id' => 'ses_' . strtolower((string) Str::ulid()),
            'title' => 'Perencanaan Meal Plan ' . now()->format('d M Y H:i'),
        ]);

        $run = AgentRun::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'run_uuid' => (string) Str::uuid(),
            'status' => 'planning',
            'provider' => (string) config('services.opencode_go.provider', 'opencode_go'),
            'model_id' => (string) config('services.opencode_go.model'),
            'input_summary' => (string) ($requestParams['instruction'] ?? 'Buat meal plan'),
            'steps_json' => $this->initialSteps(),
            'started_at' => now(),
        ]);

        if ($parentDraft) {
            $parentDraft->update(['status' => MealPlanDraft::STATUS_REVISION_REQUESTED]);
            $requestParams['parent_draft_id'] = $parentDraft->id;
        }

        $maxRounds = max(1, (int) config('services.opencode_go.max_tool_rounds', 8));
        $tools = $this->dispatcher->toolDefinitions();

        $messages = [
            ['role' => 'system', 'content' => $this->buildSystemPrompt()],
            ['role' => 'user', 'content' => $this->buildUserPrompt($requestParams, $parentDraft)],
        ];

        $draftSaved = false;

        try {
            for ($round = 1; $round <= $maxRounds; $round++) {
                $response = $this->provider->chatCompletions(
                    $messages,
                    $tools,
                    $conversation->provider_session_id
                );

                if (! empty($response['model'])) {
                    $run->update(['model_id' => $response['model']]);
                }

                $messages[] = $response['raw_assistant_message'];
                $toolCalls = $response['tool_calls'];

                if (empty($toolCalls)) {
                    break;
                }

                foreach ($toolCalls as $tc) {
                    $result = $this->dispatcher->dispatch(
                        $tc['name'],
                        $tc['arguments'],
                        $user,
                        $run,
                        $requestParams
                    );

                    $this->updateStepsFromTool($run, $tc['name'], ! ($result['error'] ?? false));

                    if ($tc['name'] === 'save_meal_plan_draft' && ($result['saved'] ?? false) === true) {
                        $draftSaved = true;
                    }

                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $tc['id'],
                        'content' => json_encode($result, JSON_UNESCAPED_UNICODE),
                    ];
                }

                if ($draftSaved) {
                    break;
                }
            }

            if ($draftSaved || $run->draft()->exists()) {
                $run->update([
                    'status' => 'completed',
                    'finished_at' => now(),
                ]);
            } else {
                $run->update([
                    'status' => 'failed',
                    'error_code' => 'DRAFT_NOT_CREATED',
                    'error_message' => 'Agen menyelesaikan putaran tanpa berhasil menyimpan draf meal plan yang valid. Silakan coba lagi atau periksa batas anggaran/kriteria.',
                    'finished_at' => now(),
                ]);
            }
        } catch (LlmProviderException $e) {
            $run->update([
                'status' => 'failed',
                'error_code' => $e->errorCode,
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $run->update([
                'status' => 'failed',
                'error_code' => 'AGENT_RUNTIME_ERROR',
                'error_message' => 'Terjadi kesalahan saat menjalankan workflow agen: ' . $e->getMessage(),
                'finished_at' => now(),
            ]);
        }

        return $run->fresh(['toolCalls', 'draft']);
    }

    private function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
Kamu adalah Porsi, AI Meal Planning Agent untuk mahasiswa yang tinggal di kos di Indonesia.
Tugasmu adalah menyusun draf meal plan yang hemat, realistis, dan aman sesuai aturan berikut:
1. Kamu WAJIB memanggil tools secara berurutan:
   - get_user_preferences
   - get_pantry_inventory
   - search_recipes
   - calculate_grocery_requirements
   - calculate_plan_cost
   - validate_plan_constraints
   - save_meal_plan_draft
2. JANGAN pernah mengarang resep, ID resep, stok pantry, atau harga. Gunakan hanya data dari hasil tool.
3. JANGAN pernah menghitung biaya sendiri; gunakan calculate_grocery_requirements dan calculate_plan_cost.
4. Jika validate_plan_constraints mengembalikan valid=false, perbaiki pilihan resep lalu hitung & validasi ulang (maksimal 2 kali).
5. Setelah valid=true, panggil save_meal_plan_draft. Kamu TIDAK memiliki akses finalisasi; pengguna yang akan menyetujui draf.
PROMPT;
    }

    private function buildUserPrompt(array $params, ?MealPlanDraft $parentDraft): string
    {
        $parts = [
            'Instruksi pengguna: ' . ($params['instruction'] ?? 'Buat meal plan.'),
            'Target anggaran: Rp' . number_format((int) ($params['budget_amount'] ?? 150000), 0, ',', '.'),
            'Periode: ' . ((int) ($params['period_days'] ?? 5)) . ' hari',
            'Porsi per hari: ' . ((int) ($params['servings'] ?? 1)) . ' porsi',
            'Maksimal waktu masak: ' . ((int) ($params['max_cooking_minutes'] ?? 30)) . ' menit',
            'Hindari pedas: ' . (! empty($params['avoid_spicy']) ? 'Ya' : 'Tidak'),
        ];

        if ($parentDraft) {
            $parts[] = "Ini adalah REVISI dari draf versi {$parentDraft->version}. Instruksi revisi: " . ($params['revision_instruction'] ?? $params['instruction'] ?? '');
        }

        return implode("\n", $parts);
    }

    private function initialSteps(): array
    {
        return [
            ['key' => 'get_user_preferences', 'label' => 'Membaca profil & batasan', 'status' => 'pending'],
            ['key' => 'get_pantry_inventory', 'label' => 'Membaca stok pantry', 'status' => 'pending'],
            ['key' => 'search_recipes', 'label' => 'Mencari resep sesuai filter', 'status' => 'pending'],
            ['key' => 'calculate_grocery_requirements', 'label' => 'Menghitung kebutuhan belanja', 'status' => 'pending'],
            ['key' => 'calculate_plan_cost', 'label' => 'Menghitung estimasi biaya', 'status' => 'pending'],
            ['key' => 'validate_plan_constraints', 'label' => 'Memvalidasi batasan & anggaran', 'status' => 'pending'],
            ['key' => 'save_meal_plan_draft', 'label' => 'Menyimpan draf menunggu persetujuan', 'status' => 'pending'],
        ];
    }

    private function updateStepsFromTool(AgentRun $run, string $toolName, bool $succeeded): void
    {
        $steps = $run->steps_json ?? $this->initialSteps();
        foreach ($steps as &$step) {
            if ($step['key'] === $toolName) {
                $step['status'] = $succeeded ? 'succeeded' : 'failed';
            }
        }
        $run->update(['steps_json' => $steps]);
    }
}
