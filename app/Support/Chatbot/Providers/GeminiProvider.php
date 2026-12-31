<?php

namespace App\Support\Chatbot\Providers;

use App\Support\Chatbot\ChatbotException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** Gemini, through Google's generateContent endpoint. */
class GeminiProvider implements ChatProvider
{
    public const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct(
        #[\SensitiveParameter]
        private string $apiKey,
        private string $model,
    ) {}

    public function reply(string $instructions, string $context, array $messages): string
    {
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])->acceptJson()->timeout(45)
                ->post(self::ENDPOINT.rawurlencode($this->model).':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => trim($instructions."\n\n".$context)]]],
                    'contents' => array_map(fn (array $message) => [
                        'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                        'parts' => [['text' => $message['content']]],
                    ], $messages),
                ])
                ->throw();
        } catch (RequestException $e) {
            throw new ChatbotException('Gemini: '.($e->response->json('error.message') ?: $e->getMessage()), previous: $e);
        } catch (ConnectionException $e) {
            throw new ChatbotException('Gemini: could not connect. '.$e->getMessage(), previous: $e);
        }

        $text = collect($response->json('candidates.0.content.parts', []))->reject(fn (array $part) => ! empty($part['thought']))->pluck('text')->filter()->join('');

        return trim($text) !== '' ? trim($text) : throw new ChatbotException('Gemini returned an empty reply.');
    }
}
