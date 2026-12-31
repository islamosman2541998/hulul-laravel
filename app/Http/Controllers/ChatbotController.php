<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\FormSubmission;
use App\Settings\ChatbotSettings;
use App\Support\Chatbot\Chatbot;
use App\Support\Chatbot\ChatbotException;
use App\Support\Phone;
use App\Support\Submissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The site chat: the visitor's message goes to the AI provider chosen in the dashboard, with the chat kept on the server
 * (the browser only holds the chat's token). The name and phone form in the chat becomes a "chat" message for the sales team.
 */
class ChatbotController extends Controller
{
    public function __construct(private Chatbot $chatbot) {}

    public function message(Request $request): JsonResponse
    {
        abort_unless($this->chatbot->isReady(), 404);

        $data = $request->validate([
            'token' => ['nullable', 'uuid'],
            'message' => ['required', 'string', 'max:1000'],
            'page_url' => ['nullable', 'url', 'max:500'],
        ]);

        $conversation = $this->conversation($data['token'] ?? null) ?? new ChatConversation([
            'token' => (string) Str::uuid(),
            'locale' => app()->getLocale(),
            'messages' => [],
            'page_url' => $data['page_url'] ?? null,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
        ]);

        if ($conversation->visitor_messages >= Chatbot::MAX_VISITOR_MESSAGES) {
            return response()->json(['token' => $conversation->token, 'reply' => __('chatbot.limit'), 'lead' => false, 'whatsapp' => true]);
        }

        $conversation->addMessage('user', trim($data['message']));
        $conversation->provider = app(ChatbotSettings::class)->provider;

        try {
            $answer = $this->chatbot->answer($conversation);
        } catch (ChatbotException $e) {
            report($e);
            $conversation->save();

            return response()->json(['token' => $conversation->token, 'reply' => __('chatbot.error'), 'lead' => false, 'whatsapp' => true]);
        }

        $conversation->addMessage('assistant', $answer['text']);
        $conversation->save();

        return response()->json([
            'token' => $conversation->token,
            'reply' => $answer['text'],
            'lead' => $answer['lead'] && ! $conversation->form_submission_id,
            'whatsapp' => $answer['whatsapp'],
        ]);
    }

    public function lead(Request $request): JsonResponse
    {
        abort_unless($this->chatbot->isReady(), 404);

        // phones typed on an Arabic keyboard (٠١٠...) count as the same digits
        $request->merge(['phone' => Phone::latinDigits($request->input('phone'))]);

        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', Phone::RULE],
            'website' => ['nullable', 'string', 'max:0'],
        ], [
            'website.max' => __('front_forms.invalid'),
        ]);

        $conversation = $this->conversation($data['token']);
        abort_if(! $conversation || $conversation->visitor_messages === 0, 422, __('front_forms.invalid'));

        if ($conversation->form_submission_id) {
            return response()->json(['message' => __('chatbot.lead_done')]);
        }

        $submission = FormSubmission::create([
            'form' => 'chatbot',
            'name' => $data['name'],
            'email' => '',
            'phone' => $data['phone'],
            'services' => [],
            'message' => $conversation->transcript($this->chatbot->name($conversation->locale)),
            'locale' => $conversation->locale,
            'page_url' => $conversation->page_url,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'consent_at' => now(),
        ]);
        $conversation->update(['form_submission_id' => $submission->id]);

        Submissions::notifyTeam($submission);

        return response()->json(['message' => __('chatbot.lead_done')], 201);
    }

    /** A chat of the last day, by its token. */
    private function conversation(?string $token): ?ChatConversation
    {
        return $token ? ChatConversation::query()->where('token', $token)->where('updated_at', '>=', now()->subDay())->first() : null;
    }
}
