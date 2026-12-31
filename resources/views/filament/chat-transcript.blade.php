{{-- One chat with the site assistant, as bubbles: the visitor on one side, the assistant on the other. --}}
<div class="hl-chatlog">
    @forelse ($getState() ?? [] as $message)
        <div @class(['hl-chatlog__msg', 'hl-chatlog__msg--bot' => $message['role'] === 'assistant'])>
            <span class="hl-chatlog__who">
                {{ $message['role'] === 'assistant' ? app(\App\Support\Chatbot\Chatbot::class)->name($getRecord()->locale) : __('chatbot.visitor') }}
                @if (! empty($message['at']))<time>{{ \Illuminate\Support\Carbon::parse($message['at'])->timezone(config('app.timezone'))->format('H:i') }}</time>@endif
            </span>
            <p dir="auto">{{ $message['content'] }}</p>
        </div>
    @empty
        <p class="hl-chatlog__empty">—</p>
    @endforelse
</div>
