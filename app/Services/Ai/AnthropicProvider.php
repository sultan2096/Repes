<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class AnthropicProvider implements AiProvider
{
    public function complete(string $prompt, array $context = []): string
    {
        $response = Http::withHeaders([
            'x-api-key' => config('repes.ai.api_key'),
            'anthropic-version' => '2023-06-01',
        ])->throw()->post(rtrim(config('repes.ai.base_url') ?: 'https://api.anthropic.com', '/').'/v1/messages', [
            'model' => config('repes.ai.model') ?: 'claude-3-5-haiku-latest',
            'max_tokens' => 1200,
            'system' => 'Tu assistes la plateforme REPES DIGITAL. Tu ne t’entraînes pas sur les données. Réponds en citant les sources fournies.',
            'messages' => [['role' => 'user', 'content' => $prompt."\n\nContexte autorisé:\n".json_encode($context, JSON_UNESCAPED_UNICODE)]],
        ]);

        return collect($response->json('content', []))->pluck('text')->implode("\n");
    }
}
