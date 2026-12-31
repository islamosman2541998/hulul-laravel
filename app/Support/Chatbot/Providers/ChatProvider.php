<?php

namespace App\Support\Chatbot\Providers;

use App\Support\Chatbot\ChatbotException;

interface ChatProvider
{
    /**
     * The assistant's next reply.
     *
     * @param  string  $instructions  the fixed part (persona and site content), the same for every visitor of one language
     * @param  string  $context  short notes about this chat (e.g. the visitor already left their number)
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages  the chat so far, starting with the visitor
     *
     * @throws ChatbotException when the provider fails or declines
     */
    public function reply(string $instructions, string $context, array $messages): string;
}
