<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class OpenAiProvider implements AiProvider
{
    public function complete(string $prompt, array $context = []): string
    {
        $response = Http::withToken(config('repes.ai.api_key'))->throw()->post(rtrim(config('repes.ai.base_url') ?: 'https://api.openai.com', '/').'/v1/chat/completions', [
            'model' => config('repes.ai.model') ?: 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => 'Tu assistes la plateforme REPES DIGITAL. Tu ne t’entraînes pas sur les données. Réponds en citant les sources fournies.'],
                ['role' => 'user', 'content' => $prompt."\n\nContexte autorisé:\n".json_encode($context, JSON_UNESCAPED_UNICODE)],
            ],
        ]);

        return (string) $response->json('choices.0.message.content', '');
    }
}
