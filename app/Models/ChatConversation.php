<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One visitor's chat with the site assistant. messages: [['role' => 'user'|'assistant', 'content' => ..., 'at' => ISO time], ...].
 */
class ChatConversation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['messages' => 'array'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
    }

    /** Adds one message and counts the visitor's ones (the per-chat limit). */
    public function addMessage(string $role, string $content): void
    {
        $this->messages = [...($this->messages ?? []), ['role' => $role, 'content' => $content, 'at' => now()->toIso8601String()]];
        if ($role === 'user') {
            $this->visitor_messages++;
        }
    }

    /** The last messages in the shape the AI providers take. */
    public function history(int $limit): array
    {
        return collect($this->messages ?? [])->take(-$limit)->values()
            ->skipUntil(fn (array $message) => $message['role'] === 'user')
            ->map(fn (array $message) => ['role' => $message['role'], 'content' => $message['content']])
            ->values()->all();
    }

    /** "Visitor: ... / Hulul: ..." lines, for the sales team. */
    public function transcript(string $assistantName): string
    {
        return collect($this->messages ?? [])
            ->map(fn (array $message) => ($message['role'] === 'user' ? __('chatbot.visitor') : $assistantName).': '.$message['content'])
            ->join("\n");
    }
}
