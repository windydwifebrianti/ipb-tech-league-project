<?php

namespace App\Services\Agent;

interface LlmProviderInterface
{
    /**
     * Send a Chat Completions request with tool definitions and stable session ID.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @return array{
     *   content: ?string,
     *   tool_calls: array<int, array{id: string, name: string, arguments: array<string, mixed>}>,
     *   raw_assistant_message: array<string, mixed>,
     *   model: string,
     *   usage: array<string, mixed>,
     *   finish_reason: ?string
     * }
     *
     * @throws LlmProviderException
     */
    public function chatCompletions(array $messages, array $tools, string $sessionId): array;
}
