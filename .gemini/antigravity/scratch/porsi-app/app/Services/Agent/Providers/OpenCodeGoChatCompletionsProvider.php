<?php

namespace App\Services\Agent\Providers;

use App\Services\Agent\LlmProviderException;
use App\Services\Agent\LlmProviderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenCodeGoChatCompletionsProvider implements LlmProviderInterface
{
    public function chatCompletions(array $messages, array $tools, string $sessionId): array
    {
        $apiKey = (string) config('services.opencode_go.key');
        $baseUrl = rtrim((string) config('services.opencode_go.base_url'), '/');
        $model = (string) config('services.opencode_go.model');
        $userAgent = (string) config('services.opencode_go.user_agent', 'Porsi-Prototype/0.3');
        $timeout = max(5, (int) config('services.opencode_go.timeout', 45));

        if ($apiKey === '' || $model === '') {
            throw new LlmProviderException(
                'OPENCODE_GO_NOT_CONFIGURED',
                'Konfigurasi OpenCode Go belum lengkap. Pastikan OPENCODE_GO_API_KEY dan OPENCODE_GO_MODEL sudah diisi pada file .env server.'
            );
        }

        try {
            $response = Http::withToken($apiKey)
                ->withHeaders([
                    'x-opencode-session' => $sessionId,
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                ])
                ->timeout($timeout)
                ->post($baseUrl . '/chat/completions', [
                    'model' => $model,
                    'messages' => $messages,
                    'tools' => $tools,
                    'tool_choice' => 'auto',
                ]);
        } catch (ConnectionException $e) {
            throw new LlmProviderException(
                'PROVIDER_TIMEOUT_OR_CONNECTION',
                'Gagal terhubung ke endpoint OpenCode Go (timeout atau koneksi terputus). Silakan coba lagi.'
            );
        }

        $status = $response->status();
        if ($status === 401 || $status === 403) {
            throw new LlmProviderException(
                'PROVIDER_AUTH_ERROR',
                'Autentikasi ke OpenCode Go ditolak (HTTP ' . $status . '). Periksa OPENCODE_GO_API_KEY dan izin akses workspace.',
                $status
            );
        }

        if ($status === 429) {
            throw new LlmProviderException(
                'PROVIDER_RATE_LIMITED',
                'Batas pemakaian / rate limit OpenCode Go tercapai (HTTP 429). Tunggu beberapa saat lalu coba lagi.',
                429
            );
        }

        if ($response->failed()) {
            $errMsg = $response->json('error.message') ?? $response->body();
            $safeSnippet = mb_substr(strip_tags((string) $errMsg), 0, 200);
            throw new LlmProviderException(
                'PROVIDER_HTTP_ERROR',
                "OpenCode Go mengembalikan error HTTP {$status}: {$safeSnippet}",
                $status
            );
        }

        $payload = $response->json();
        if (! is_array($payload) || empty($payload['choices'][0]['message'])) {
            throw new LlmProviderException(
                'PROVIDER_INVALID_RESPONSE',
                'Respons dari OpenCode Go tidak memiliki struktur choices/message yang valid.',
                $status
            );
        }

        $choice = $payload['choices'][0];
        $assistantMsg = $choice['message'];
        $parsedToolCalls = [];

        foreach ($assistantMsg['tool_calls'] ?? [] as $tc) {
            $fnName = $tc['function']['name'] ?? '';
            $rawArgs = $tc['function']['arguments'] ?? '{}';
            $decodedArgs = is_string($rawArgs) ? json_decode($rawArgs, true) : $rawArgs;

            $parsedToolCalls[] = [
                'id' => (string) ($tc['id'] ?? uniqid('tc_', true)),
                'name' => (string) $fnName,
                'arguments' => is_array($decodedArgs) ? $decodedArgs : [],
            ];
        }

        return [
            'content' => $assistantMsg['content'] ?? null,
            'tool_calls' => $parsedToolCalls,
            'raw_assistant_message' => $assistantMsg,
            'model' => (string) ($payload['model'] ?? $model),
            'usage' => is_array($payload['usage'] ?? null) ? $payload['usage'] : [],
            'finish_reason' => $choice['finish_reason'] ?? null,
        ];
    }
}
