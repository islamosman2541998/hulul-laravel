<?php

namespace App\Support\Chatbot\Providers;

use App\Support\Chatbot\ChatbotException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** ChatGPT, through OpenAI's Chat Completions endpoint. */
class OpenAiProvider implements ChatProvider
{
    public const ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    public function __construct(
        #[\SensitiveParameter]
        private string $apiKey,
        private string $model,
    ) {}

    public function reply(string $instructions, string $context, array $messages): string
    {
        try {
            $text = Http::withToken($this->apiKey)->acceptJson()->timeout(45)
                ->post(self::ENDPOINT, [
                    'model' => $this->model,
                    'messages' => [['role' => 'system', 'content' => trim($instructions."\n\n".$context)], ...$messages],
                ])
                ->throw()->json('choices.0.message.content');
        } catch (RequestException $e) {
            throw new ChatbotException('ChatGPT: '.($e->response->json('error.message') ?: $e->getMessage()), previous: $e);
        } catch (ConnectionException $e) {
            throw new ChatbotException('ChatGPT: could not connect. '.$e->getMessage(), previous: $e);
        }

        return is_string($text) && trim($text) !== '' ? trim($text) : throw new ChatbotException('ChatGPT returned an empty reply.');
    }
}
