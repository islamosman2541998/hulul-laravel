<?php

namespace App\Support\Chatbot;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Support\Chatbot\Providers\GeminiProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Psr\Http\Client\ClientInterface;

/**
 * The chat models a provider offers to an API key, for the model dropdown in the dashboard.
 * Lists are kept for an hour per key; a failure is kept for a minute so a wrong key does not call the provider on every click.
 */
class ModelCatalog
{
    public const OPENAI_MODELS = 'https://api.openai.com/v1/models';

    /** Gemini models with a free tier (with daily limits), from Google's pricing page: the Flash and Flash-Lite families and Gemma. */
    private const GEMINI_FREE = '/^(gemma-|gemini-[\d.]+-flash|gemini-flash(-lite)?-latest$|gemini-helium$|gemini-4-hydrogen$)/';

    /** Gemini models that do not chat in text (audio, images, music, video, embeddings, agents...). */
    private const GEMINI_NOT_CHAT = '/(embedding|imagen|veo|tts|image|aqa|live|audio|transcribe|robotics|computer-use|nano-banana|lyria|antigravity|deep-research|customtools)/';

    /** OpenAI models that are not text chat models. */
    private const OPENAI_NOT_CHAT = '/(audio|realtime|tts|transcribe|image|search|embedding|moderation|instruct|codex|computer-use|dall-e|whisper)/';

    public function __construct(private ?ClientInterface $claudeTransporter = null) {}

    /**
     * @return array<string, array{label: string, free: bool}> keyed by model id, newest first where the provider says
     *
     * @throws ChatbotException when the provider refuses the key or cannot be reached
     */
    public function models(string $provider, #[\SensitiveParameter] string $apiKey): array
    {
        $cacheKey = 'chatbot-models:'.$provider.':'.hash('sha256', $apiKey);
        if (is_string($failure = Cache::get($cacheKey.':failed'))) {
            throw new ChatbotException($failure);
        }

        try {
            return Cache::remember($cacheKey, now()->addHour(), fn () => match ($provider) {
                'claude' => $this->claude($apiKey),
                'openai' => $this->openai($apiKey),
                'gemini' => $this->gemini($apiKey),
                default => throw new ChatbotException("Unknown provider {$provider}."),
            });
        } catch (ChatbotException $e) {
            Cache::put($cacheKey.':failed', $e->getMessage(), now()->addMinute());

            throw $e;
        }
    }

    /** @return array<string, array{label: string, free: bool}> */
    private function claude(string $apiKey): array
    {
        $client = new Client(
            apiKey: $apiKey,
            requestOptions: $this->claudeTransporter ? ['transporter' => $this->claudeTransporter, 'maxRetries' => 0] : ['timeout' => 15, 'maxRetries' => 0],
        );

        try {
            $models = $client->models->list(limit: 1000)->getItems();
        } catch (APIStatusException $e) {
            throw new ChatbotException('Claude: '.$e->getMessage(), previous: $e);
        } catch (APIConnectionException $e) {
            throw new ChatbotException('Claude: could not connect. '.$e->getMessage(), previous: $e);
        }

        return collect($models)->mapWithKeys(fn ($model) => [$model->id => ['label' => $model->displayName, 'free' => false]])->all();
    }

    /** @return array<string, array{label: string, free: bool}> */
    private function openai(string $apiKey): array
    {
        $models = $this->fetch('ChatGPT', fn () => Http::withToken($apiKey)->acceptJson()->timeout(15)->get(self::OPENAI_MODELS)->throw()->json('data', []));

        return collect($models)
            ->filter(fn (array $model) => preg_match('/^(gpt-|o\d|chatgpt-)/', $model['id'] ?? '') && ! preg_match(self::OPENAI_NOT_CHAT, $model['id']))
            ->sortByDesc('created')
            ->mapWithKeys(fn (array $model) => [$model['id'] => ['label' => $model['id'], 'free' => false]])
            ->all();
    }

    /** @return array<string, array{label: string, free: bool}> */
    private function gemini(string $apiKey): array
    {
        $models = $this->fetch('Gemini', fn () => Http::withHeaders(['x-goog-api-key' => $apiKey])->acceptJson()->timeout(15)
            ->get(rtrim(GeminiProvider::ENDPOINT, '/'), ['pageSize' => 1000])->throw()->json('models', []));

        return collect($models)
            ->filter(fn (array $model) => in_array('generateContent', $model['supportedGenerationMethods'] ?? [], true))
            ->mapWithKeys(fn (array $model) => [str_replace('models/', '', $model['name']) => $model['displayName'] ?? $model['name']])
            ->reject(fn (string $label, string $id) => (bool) preg_match(self::GEMINI_NOT_CHAT, $id))
            ->map(fn (string $label, string $id) => ['label' => $label, 'free' => (bool) preg_match(self::GEMINI_FREE, $id)])
            ->all();
    }

    /**
     * @param  \Closure(): mixed  $request
     *
     * @throws ChatbotException
     */
    private function fetch(string $name, \Closure $request): array
    {
        try {
            $result = $request();
        } catch (RequestException $e) {
            throw new ChatbotException($name.': '.($e->response->json('error.message') ?: $e->getMessage()), previous: $e);
        } catch (ConnectionException $e) {
            throw new ChatbotException($name.': could not connect. '.$e->getMessage(), previous: $e);
        }

        return is_array($result) ? $result : [];
    }
}
