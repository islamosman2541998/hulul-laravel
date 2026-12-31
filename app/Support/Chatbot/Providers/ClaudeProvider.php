<?php

namespace App\Support\Chatbot\Providers;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\NotFoundException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Support\Chatbot\ChatbotException;
use Psr\Http\Client\ClientInterface;

/** Claude, through Anthropic's official PHP SDK. */
class ClaudeProvider implements ChatProvider
{
    /** Models that take the server-side fallback when a safety check declines a reply. */
    private const FALLBACK_MODELS = ['claude-opus-5-6', 'claude-sonnet-5-6'];

    public function __construct(
        #[\SensitiveParameter]
        private string $apiKey,
        private string $model,
        private ?ClientInterface $transporter = null,
    ) {}

    public function reply(string $instructions, string $context, array $messages): string
    {
        $client = new Client(
            apiKey: $this->apiKey,
            requestOptions: $this->transporter ? ['transporter' => $this->transporter, 'maxRetries' => 0] : ['timeout' => 45, 'maxRetries' => 1],
        );

        $params = [
            'model' => $this->model,
            // thinking counts toward this cap; the reply itself is a few sentences
            'maxTokens' => 4000,
            // the long fixed part is cached, so later messages read it at a tenth of the price
            'system' => array_values(array_filter([
                ['type' => 'text', 'text' => $instructions, 'cacheControl' => ['type' => 'ephemeral']],
                $context !== '' ? ['type' => 'text', 'text' => $context] : null,
            ])),
            'messages' => $messages,
            // a chat answer does not need deep reasoning; low keeps replies quick
            'outputConfig' => ['effort' => 'low'],
        ];

        try {
            $message = in_array($this->model, self::FALLBACK_MODELS, true)
                ? $client->beta->messages->create(...$params, betas: ['server-side-fallback-2026-07-01'], fallbacks: 'default')
                : $client->messages->create(...$params);
        } catch (AuthenticationException $e) {
            throw new ChatbotException('Claude: the API key was refused. '.$e->getMessage(), previous: $e);
        } catch (NotFoundException $e) {
            throw new ChatbotException('Claude: model not found ('.$this->model.'). '.$e->getMessage(), previous: $e);
        } catch (RateLimitException $e) {
            throw new ChatbotException('Claude: rate limit reached. '.$e->getMessage(), previous: $e);
        } catch (APIStatusException $e) {
            throw new ChatbotException('Claude: '.$e->getMessage(), previous: $e);
        } catch (APIConnectionException $e) {
            throw new ChatbotException('Claude: could not connect. '.$e->getMessage(), previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new ChatbotException('Claude declined to answer this message.');
        }

        $text = collect($message->content)->filter(fn ($block) => $block->type === 'text')->map(fn ($block) => $block->text)->join('');

        return trim($text) !== '' ? trim($text) : throw new ChatbotException('Claude returned an empty reply.');
    }
}
