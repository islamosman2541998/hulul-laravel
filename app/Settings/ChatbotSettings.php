<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The site chat assistant: which AI provider answers, its keys and models, the assistant's name and greeting,
 * and extra information the team adds on top of the site content. Text fields are ['ar' => ..., 'en' => ...].
 */
class ChatbotSettings extends Settings
{
    public const PROVIDERS = ['claude', 'openai', 'gemini'];

    public const CLAUDE_MODELS = ['claude-opus-5-6', 'claude-sonnet-5-6', 'claude-haiku-5-5'];

    public bool $enabled;

    /** One of PROVIDERS. */
    public string $provider;

    public ?string $claude_key;

    public string $claude_model;

    public ?string $openai_key;

    public string $openai_model;

    public ?string $gemini_key;

    public string $gemini_model;

    public array $name;

    public array $welcome;

    /** Quick questions the visitor can tap under the greeting: ['ar' => [...], 'en' => [...]]. */
    public array $suggestions;

    /** Free text the assistant may answer from, beside the site content (ways of working, policies, answers...). */
    public string $knowledge;

    public static function group(): string
    {
        return 'chatbot';
    }

    public static function encrypted(): array
    {
        return ['claude_key', 'openai_key', 'gemini_key'];
    }

    public function keyFor(string $provider): ?string
    {
        return $this->{$provider.'_key'} ?: null;
    }

    public function modelFor(string $provider): string
    {
        return trim((string) $this->{$provider.'_model'});
    }
}
