<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenAIService
{
    protected string $apiKey;
    protected string $base;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.ai.api_key') ?? env('AI_API_KEY');
        $this->base   = config('services.ai.base') ?? env('AI_API_BASE', 'https://api.openai.com/v1');
        $this->model  = config('services.ai.model') ?? env('AI_MODEL', 'gpt-4o-mini');
    }

    /**
     * Sends a chat request and returns decoded JSON response.
     *
     * @param string $prompt
     * @param array $options
     * @return array
     */
    public function chat(string $prompt, array $options = []): array
    {
        $payload = array_merge([
            'model' => $this->model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            // optional default params:
            'temperature' => $options['temperature'] ?? 0.2,
            'max_tokens' => $options['max_tokens'] ?? 800,
        ], $options['extra_payload'] ?? []);

        $resp = Http::withToken($this->apiKey)
            ->acceptJson()
            ->post($this->base . '/chat/completions', $payload);

        if (!$resp->successful()) {
            return [
                'success' => false,
                'status' => $resp->status(),
                'body' => $resp->body(),
            ];
        }

        $json = $resp->json();

        // Parse a common response shape for chat completions
        $answer = null;
        $tokens = null;
        if (isset($json['choices'][0]['message']['content'])) {
            $answer = $json['choices'][0]['message']['content'];
        } elseif (isset($json['choices'][0]['text'])) {
            $answer = $json['choices'][0]['text'];
        }

        // Optional token usage field
        if (isset($json['usage']['total_tokens'])) {
            $tokens = (int) $json['usage']['total_tokens'];
        }

        return [
            'success' => true,
            'model' => $json['model'] ?? $this->model,
            'answer' => $answer,
            'raw' => $json,
            'tokens' => $tokens,
        ];
    }
}
