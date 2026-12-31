<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ManageChatbot;
use App\Filament\Resources\ChatConversations\Pages\ListChatConversations;
use App\Filament\Resources\ChatConversations\Pages\ViewChatConversation;
use App\Jobs\SendSubmissionMail;
use App\Models\Branch;
use App\Models\ChatConversation;
use App\Models\FormSubmission;
use App\Models\Page;
use App\Models\Service;
use App\Models\User;
use App\Settings\ChatbotSettings;
use App\Support\Chatbot\Chatbot;
use App\Support\Chatbot\ChatbotKnowledge;
use App\Support\Chatbot\ModelCatalog;
use App\Support\Chatbot\Providers\ClaudeProvider;
use App\Support\Chatbot\Providers\GeminiProvider;
use App\Support\Chatbot\Providers\OpenAiProvider;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{request: RequestInterface}> requests the Claude provider sent */
    private array $claudeRequests = [];

    /** @var int calls to Anthropic's model list */
    private int $claudeModelCalls = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // the dashboard's model dropdowns read each provider's model list: never the real services
        Http::preventStrayRequests();
        Http::fake([
            ModelCatalog::OPENAI_MODELS => fn (HttpRequest $request) => $request->hasHeader('Authorization', 'Bearer sk-wrong')
                ? Http::response(['error' => ['message' => 'Incorrect API key provided']], 401)
                : Http::response(['data' => [
                    ['id' => 'gpt-5-mini', 'created' => 200], ['id' => 'gpt-5.5', 'created' => 300],
                    ['id' => 'whisper-1', 'created' => 100], ['id' => 'dall-e-3', 'created' => 100], ['id' => 'gpt-4o-realtime-preview', 'created' => 250],
                ]]),
            'generativelanguage.googleapis.com/v1beta/models?*' => Http::response(['models' => [
                ['name' => 'models/gemini-3.5-flash-lite', 'displayName' => 'Gemini 3.5 Flash-Lite', 'supportedGenerationMethods' => ['generateContent', 'countTokens']],
                ['name' => 'models/gemini-3.1-pro-preview', 'displayName' => 'Gemini 3.1 Pro Preview', 'supportedGenerationMethods' => ['generateContent']],
                ['name' => 'models/gemma-4-27b-it', 'displayName' => 'Gemma 4 27B', 'supportedGenerationMethods' => ['generateContent']],
                ['name' => 'models/gemini-embedding-001', 'displayName' => 'Gemini Embedding', 'supportedGenerationMethods' => ['embedContent']],
                ['name' => 'models/gemini-3.5-flash-image', 'displayName' => 'Nano Banana', 'supportedGenerationMethods' => ['generateContent']],
                ['name' => 'models/lyria-4', 'displayName' => 'Lyria 4', 'supportedGenerationMethods' => ['generateContent']],
            ]]),
        ]);
        $this->app->bind(ModelCatalog::class, fn () => new ModelCatalog(new GuzzleClient(['handler' => HandlerStack::create(function () {
            $this->claudeModelCalls++;

            return Create::promiseFor(new PsrResponse(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [
                    ['type' => 'model', 'id' => 'claude-opus-5-6', 'display_name' => 'Claude Opus 5.6', 'created_at' => '2026-11-01T00:00:00Z'],
                    ['type' => 'model', 'id' => 'claude-haiku-5-5', 'display_name' => 'Claude Haiku 5.5', 'created_at' => '2026-10-01T00:00:00Z'],
                ],
                'has_more' => false, 'first_id' => 'claude-opus-5-6', 'last_id' => 'claude-haiku-5-5',
            ])));
        })])));
    }

    private function enable(string $provider = 'claude', array $values = []): ChatbotSettings
    {
        $settings = app(ChatbotSettings::class);
        $settings->enabled = true;
        $settings->provider = $provider;
        $settings->{$provider.'_key'} = 'sk-test-secret-9876';
        if ($provider !== 'claude') {
            $settings->{$provider.'_model'} = $provider === 'openai' ? 'gpt-test' : 'gemini-test';
        }
        foreach ($values as $key => $value) {
            $settings->{$key} = $value;
        }
        $settings->save();

        return $settings;
    }

    /** Claude answers with these texts in turn; every request is kept in $claudeRequests. */
    private function fakeClaude(string ...$replies): void
    {
        $mock = new MockHandler(array_map(fn (string $text) => new PsrResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-6',
            'content' => [['type' => 'text', 'text' => $text]],
            'stop_reason' => 'end_turn', 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ])), $replies));
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->claudeRequests));

        $this->app->bind(ClaudeProvider::class, fn ($app, array $arguments) => new ClaudeProvider(
            $arguments['apiKey'], $arguments['model'], new GuzzleClient(['handler' => $stack]),
        ));
    }

    private function claudeBody(int $index): array
    {
        return json_decode((string) $this->claudeRequests[$index]['request']->getBody(), true);
    }

    private function startPage(): void
    {
        Page::query()->create(['key' => 'start', 'title' => ['ar' => 'ابدأ مشروعك', 'en' => 'Start a project'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);
    }

    public function test_the_widget_shows_only_when_the_chatbot_is_on_and_its_provider_has_a_key(): void
    {
        $this->startPage();
        Branch::query()->create(['key' => 'eg', 'name' => ['ar' => 'مصر', 'en' => 'Egypt'], 'phones' => ['+201000000000'], 'email' => 'eg@example.com', 'whatsapp' => '+201000000000', 'is_active' => true, 'sort_order' => 1]);
        $this->get('/ar/start-project')->assertOk()->assertDontSee('data-chat ', false)
            ->assertDontSee('data-chat-open', false)->assertSee('data-wa-toggle', false);

        $this->enable('claude', ['claude_key' => null]);
        $this->get('/ar/start-project')->assertOk()->assertDontSee('data-chat ', false);

        $this->enable();
        $page = $this->get('/ar/start-project')->assertOk();
        $page->assertSee('data-chat ', false)->assertSee(route('ar.chat'), false)->assertSee('حلول');
        // the assistant mascot takes the WhatsApp mascot's place and opens the chat
        $page->assertSee('data-chat-open', false)->assertSee('أنا مساعدك الشخصي')->assertDontSee('data-wa-toggle', false);
        $page->assertDontSee('sk-test-secret-9876');
    }

    public function test_the_chat_is_closed_while_the_chatbot_is_off(): void
    {
        $this->postJson(route('ar.chat'), ['message' => 'أهلاً'])->assertNotFound();
        $this->postJson(route('ar.chat.lead'), ['token' => fake()->uuid(), 'name' => 'منى', 'phone' => '+201012345678'])->assertNotFound();
        $this->assertSame(0, ChatConversation::count());
    }

    public function test_claude_answers_from_the_site_content_and_the_chat_is_kept_on_the_server(): void
    {
        Service::query()->create(['slug' => 'branding', 'name' => ['ar' => 'الهوية البصرية', 'en' => 'Branding'], 'short' => ['ar' => 'نبني هوية', 'en' => 'We build brands']]);
        Service::query()->create(['slug' => 'hidden', 'name' => ['ar' => 'خدمة مخفية', 'en' => 'Hidden'], 'short' => ['ar' => 'مخفية', 'en' => 'Hidden'], 'is_active' => false]);
        $this->enable('claude', ['knowledge' => 'مواعيد الواتساب من 10 الصبح لـ 6 المسا.']);
        $this->fakeClaude('إحنا بنعمل هوية بصرية كاملة.', "تمام، سيب اسمك ورقمك وفريقنا يكلمك.\n[[lead]]");

        $first = $this->postJson(route('ar.chat'), ['message' => 'بتعملوا إيه؟', 'page_url' => url('/ar')])
            ->assertOk()->assertJson(['reply' => 'إحنا بنعمل هوية بصرية كاملة.', 'lead' => false, 'whatsapp' => false]);

        $body = $this->claudeBody(0);
        $this->assertSame('claude-opus-5-6', $body['model']);
        $this->assertSame(['type' => 'ephemeral'], $body['system'][0]['cache_control']);
        $this->assertStringContainsString('الهوية البصرية', $body['system'][0]['text']);
        $this->assertStringContainsString('مواعيد الواتساب', $body['system'][0]['text']);
        $this->assertStringNotContainsString('خدمة مخفية', $body['system'][0]['text']);
        // the visible services are counted for it, so it never miscounts them
        $this->assertStringContainsString("Hulul offers exactly 1 services:\n1. الهوية البصرية", $body['system'][0]['text']);
        $this->assertSame([['role' => 'user', 'content' => 'بتعملوا إيه؟']], $body['messages']);
        $this->assertSame('Bearer sk-test-secret-9876', $this->claudeRequests[0]['request']->getHeaderLine('Authorization'));
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $this->claudeRequests[0]['request']->getHeaderLine('anthropic-beta'));
        $this->assertSame('default', $body['fallbacks']);

        // the next message carries the chat so far, and the marker becomes the form flag
        $this->postJson(route('ar.chat'), ['token' => $first->json('token'), 'message' => 'عايز أبدأ مشروع'])
            ->assertOk()->assertJson(['token' => $first->json('token'), 'reply' => 'تمام، سيب اسمك ورقمك وفريقنا يكلمك.', 'lead' => true]);
        $this->assertCount(3, $this->claudeBody(1)['messages']);

        $chat = ChatConversation::sole();
        $this->assertSame(2, $chat->visitor_messages);
        $this->assertCount(4, $chat->messages);
        $this->assertSame('ar', $chat->locale);
        $this->assertSame('claude', $chat->provider);
        $this->assertSame(url('/ar'), $chat->page_url);
    }

    public function test_chatgpt_and_gemini_get_the_instructions_and_the_chat_in_their_own_format(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => "Sure!\n[[whatsapp]]"]]]]),
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'The visitor greets me.', 'thought' => true], ['text' => 'أهلاً بيك']]]]]]),
        ]);

        $this->enable('openai');
        $this->postJson(route('en.chat'), ['message' => 'Hi'])->assertOk()->assertJson(['reply' => 'Sure!', 'whatsapp' => true]);
        Http::assertSent(fn (HttpRequest $request) => $request->url() === OpenAiProvider::ENDPOINT
            && $request->hasHeader('Authorization', 'Bearer sk-test-secret-9876')
            && $request['model'] === 'gpt-test'
            && $request['messages'][0]['role'] === 'system'
            && $request['messages'][1] === ['role' => 'user', 'content' => 'Hi']);

        $this->enable('gemini');
        $token = $this->postJson(route('ar.chat'), ['message' => 'أهلاً'])->assertOk()->assertJson(['reply' => 'أهلاً بيك'])->json('token');
        $this->postJson(route('ar.chat'), ['token' => $token, 'message' => 'فروعكم فين؟'])->assertOk();
        Http::assertSent(fn (HttpRequest $request) => $request->url() === GeminiProvider::ENDPOINT.'gemini-test:generateContent'
            && $request->hasHeader('x-goog-api-key', 'sk-test-secret-9876')
            && filled($request['systemInstruction']['parts'][0]['text'])
            && array_column($request['contents'], 'role') === ['user', 'model', 'user']);
    }

    public function test_a_provider_failure_gives_the_visitor_whatsapp_instead_of_an_error(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'Incorrect API key provided']], 401)]);
        $this->enable('openai');

        $this->postJson(route('ar.chat'), ['message' => 'أهلاً'])
            ->assertOk()->assertJson(['reply' => __('chatbot.error', [], 'ar'), 'whatsapp' => true, 'lead' => false]);
        $this->assertSame(1, ChatConversation::sole()->visitor_messages);
    }

    public function test_one_chat_is_limited_and_messages_are_validated(): void
    {
        $this->enable();
        $this->fakeClaude();
        $this->postJson(route('ar.chat'), ['message' => ''])->assertStatus(422)->assertJsonValidationErrors('message');
        $this->postJson(route('ar.chat'), ['message' => str_repeat('a', 1001)])->assertStatus(422)->assertJsonValidationErrors('message');

        $chat = ChatConversation::create(['token' => fake()->uuid(), 'locale' => 'ar', 'messages' => [], 'visitor_messages' => 30]);
        $this->postJson(route('ar.chat'), ['token' => $chat->token, 'message' => 'تاني'])
            ->assertOk()->assertJson(['reply' => __('chatbot.limit', [], 'ar'), 'whatsapp' => true]);
        $this->assertCount(0, $this->claudeRequests);
    }

    public function test_the_name_and_phone_form_sends_the_chat_to_the_sales_team_once(): void
    {
        Queue::fake();
        $this->enable();
        $this->fakeClaude("ممكن تسيب رقمك؟\n[[lead]]", 'هيكلموك قريب.');
        $token = $this->postJson(route('ar.chat'), ['message' => 'عايز موقع'])->json('token');

        $this->postJson(route('ar.chat.lead'), ['token' => $token, 'name' => 'منى', 'phone' => '(--- --- --)'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->postJson(route('ar.chat.lead'), ['token' => fake()->uuid(), 'name' => 'منى', 'phone' => '+201012345678'])->assertStatus(422);
        $this->postJson(route('ar.chat.lead'), ['token' => $token, 'name' => 'منى', 'phone' => '+201012345678', 'website' => 'spam'])->assertStatus(422);
        $this->assertSame(0, FormSubmission::count());

        // typed on an Arabic keyboard
        $this->postJson(route('ar.chat.lead'), ['token' => $token, 'name' => 'منى', 'phone' => '+٢٠١٠١٢٣٤٥٦٧٨'])
            ->assertCreated()->assertJson(['message' => __('chatbot.lead_done', [], 'ar')]);
        $this->postJson(route('ar.chat.lead'), ['token' => $token, 'name' => 'منى', 'phone' => '+201012345678'])->assertOk();

        $submission = FormSubmission::sole();
        $this->assertSame('chatbot', $submission->form);
        $this->assertSame('+201012345678', $submission->phone);
        $this->assertStringContainsString('عايز موقع', $submission->message);
        $this->assertStringContainsString('ممكن تسيب رقمك؟', $submission->message);
        $this->assertSame($submission->id, ChatConversation::sole()->form_submission_id);
        Queue::assertPushed(SendSubmissionMail::class, fn ($job) => $job->submissionId === $submission->id);

        // after the details are in, the assistant is told so and the form does not come back
        $this->postJson(route('ar.chat'), ['token' => $token, 'message' => 'تمام'])->assertOk()->assertJson(['lead' => false]);
        $this->assertStringContainsString('already left their name and phone number', $this->claudeBody(1)['system'][1]['text']);
    }

    public function test_chatting_does_not_use_up_the_contact_form_limit(): void
    {
        Queue::fake();
        $this->enable();
        $this->fakeClaude(...array_fill(0, 6, 'تمام'));
        $token = null;
        foreach (range(1, 6) as $i) {
            $token = $this->postJson(route('ar.chat'), ['token' => $token, 'message' => 'سؤال '.$i])->assertOk()->json('token');
        }

        $this->postJson(route('ar.chat.lead'), ['token' => $token, 'name' => 'منى', 'phone' => '+201012345678'])->assertCreated();
        $this->postJson(route('ar.contact.submit'), ['name' => 'منى', 'phone' => '+201012345678', 'consent' => '1'])->assertCreated();
    }

    public function test_one_address_gets_a_daily_number_of_messages_even_across_new_chats(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'تمام']]]]]])]);
        $this->enable('gemini');

        foreach (range(1, 150) as $i) {
            if ($i % 20 === 1) {
                $this->travel(1)->minutes();
            }
            $this->postJson(route('ar.chat'), ['message' => 'سؤال'])->assertOk();
        }
        $this->travel(1)->minutes();
        $this->postJson(route('ar.chat'), ['message' => 'سؤال'])->assertTooManyRequests();

        $this->travel(1)->days();
        $this->postJson(route('ar.chat'), ['message' => 'سؤال'])->assertOk();
    }

    public function test_old_chats_lose_the_visitor_address_with_the_form_messages(): void
    {
        $old = ChatConversation::create(['token' => fake()->uuid(), 'locale' => 'ar', 'messages' => [], 'ip' => '10.0.0.1']);
        $old->forceFill(['created_at' => now()->subYears(3)])->save();
        $recent = ChatConversation::create(['token' => fake()->uuid(), 'locale' => 'ar', 'messages' => [], 'ip' => '10.0.0.2']);

        $this->artisan('submissions:anonymize-ip')->assertSuccessful();

        $this->assertNull($old->fresh()->ip);
        $this->assertSame('10.0.0.2', $recent->fresh()->ip);
    }

    public function test_saved_keys_stay_encrypted_and_never_go_back_to_the_settings_form(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = tap(User::factory()->create())->assignRole(User::SUPER_ADMIN);
        $this->enable();

        $this->assertStringNotContainsString('sk-test-secret-9876', (string) DB::table('settings')->where('group', 'chatbot')->where('name', 'claude_key')->value('payload'));

        $page = Livewire::actingAs($admin)->test(ManageChatbot::class)->assertFormSet(['claude_key' => null, 'enabled' => true]);
        $this->assertStringNotContainsString('sk-test-secret-9876', $page->html());

        // an empty field keeps the saved key; a new value replaces it; the checkbox removes it
        $page->fillForm(['openai_key' => 'sk-openai-new', 'openai_model' => 'gpt-test'])->call('save')->assertHasNoFormErrors();
        $settings = app(ChatbotSettings::class)->refresh();
        $this->assertSame('sk-test-secret-9876', $settings->claude_key);
        $this->assertSame('sk-openai-new', $settings->openai_key);

        Livewire::actingAs($admin)->test(ManageChatbot::class)->fillForm(['openai_key_remove' => true])->call('save')->assertHasNoFormErrors();
        $this->assertNull(app(ChatbotSettings::class)->refresh()->openai_key);

        // switching on a provider without a key is refused
        Livewire::actingAs($admin)->test(ManageChatbot::class)->fillForm(['provider' => 'gemini', 'enabled' => true])->call('save')
            ->assertHasFormErrors(['gemini_key' => 'required', 'gemini_model' => 'required']);
    }

    public function test_the_connection_test_uses_the_key_and_model_typed_in_the_form_before_saving(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'أهلاً بيك']]]]]])]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = tap(User::factory()->create())->assignRole(User::SUPER_ADMIN);
        $this->enable();

        Livewire::actingAs($admin)->test(ManageChatbot::class)
            ->fillForm(['provider' => 'gemini'])
            ->callAction('test')
            ->assertNotified(__('admin.chatbot.test_failed'));
        Http::assertNothingSent();

        Livewire::actingAs($admin)->test(ManageChatbot::class)
            ->fillForm(['provider' => 'gemini', 'gemini_key' => 'gm-typed-key', 'gemini_model' => 'gemini-typed'])
            ->callAction('test')
            ->assertNotified(__('admin.chatbot.test_ok'));
        Http::assertSent(fn (HttpRequest $request) => $request->url() === GeminiProvider::ENDPOINT.'gemini-typed:generateContent'
            && $request->hasHeader('x-goog-api-key', 'gm-typed-key'));

        $settings = app(ChatbotSettings::class)->refresh();
        $this->assertSame('claude', $settings->provider);
        $this->assertNull($settings->gemini_key);
    }

    public function test_the_chat_log_is_for_sales_and_the_settings_for_super_admins(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $chat = ChatConversation::create(['token' => fake()->uuid(), 'locale' => 'ar', 'messages' => [
            ['role' => 'user', 'content' => 'خدماتكم إيه؟'], ['role' => 'assistant', 'content' => 'إحنا بنعمل تسويق.'],
        ], 'visitor_messages' => 1]);
        $sales = tap(User::factory()->create())->assignRole('sales');
        $editor = tap(User::factory()->create())->assignRole('editor');
        $admin = tap(User::factory()->create())->assignRole(User::SUPER_ADMIN);

        $this->actingAs($sales)->get('/admin/chat-conversations')->assertOk();
        Livewire::actingAs($sales)->test(ViewChatConversation::class, ['record' => $chat->getRouteKey()])
            ->assertSee('خدماتكم إيه؟')->assertSee('إحنا بنعمل تسويق.');
        $this->actingAs($sales)->get('/admin/manage-chatbot')->assertForbidden();

        $this->actingAs($editor)->get('/admin/chat-conversations')->assertForbidden();
        $this->actingAs($editor)->get('/admin/manage-chatbot')->assertForbidden();

        $this->actingAs($admin)->get('/admin/manage-chatbot')->assertOk();
        Livewire::actingAs($admin)->test(ListChatConversations::class)->assertCanSeeTableRecords([$chat]);
    }

    public function test_the_quick_questions_are_edited_in_the_dashboard_and_show_in_the_chat(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = tap(User::factory()->create())->assignRole(User::SUPER_ADMIN);
        $this->startPage();
        $this->enable();
        $this->get('/ar/start-project')->assertSee('أشوف أعمالكم فين؟');

        $undoRepeaterFake = Repeater::fake();
        Livewire::actingAs($admin)->test(ManageChatbot::class)
            ->fillForm(['suggestions' => ['ar' => [['text' => 'عندكم عروض؟'], ['text' => 'خدماتكم إيه؟']], 'en' => [['text' => 'Any offers?']]]])
            ->call('save')->assertHasNoFormErrors();
        $undoRepeaterFake();

        $this->assertSame(['عندكم عروض؟', 'خدماتكم إيه؟'], app(ChatbotSettings::class)->suggestions['ar']);
        $this->get('/ar/start-project')->assertSeeInOrder(['data-chat-chip>عندكم عروض؟', 'data-chat-chip>خدماتكم إيه؟'], false)->assertDontSee('أشوف أعمالكم فين؟');
        $this->get('/start-project')->assertSee('data-chat-chip>Any offers?', false);
    }

    public function test_each_provider_offers_its_chat_models_in_a_dropdown_and_says_which_are_free(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = tap(User::factory()->create())->assignRole(User::SUPER_ADMIN);
        $this->enable('claude', ['openai_key' => 'sk-openai', 'gemini_key' => 'gm-key']);

        $page = Livewire::actingAs($admin)->test(ManageChatbot::class)
            ->assertSee('Every Claude model is paid per use')->assertSee('free daily quota', false);
        $page->assertFormFieldExists('claude_model', function (Select $select): bool {
            $this->assertSame(['claude-opus-5-6' => 'Claude Opus 5.6 (claude-opus-5-6)', 'claude-haiku-5-5' => 'Claude Haiku 5.5 (claude-haiku-5-5)'], $select->getOptions());

            return true;
        });
        $page->assertFormFieldExists('openai_model', function (Select $select): bool {
            // chat models only, newest first
            $this->assertSame(['gpt-5.5', 'gpt-5-mini'], array_keys($select->getOptions()));

            return true;
        });
        $page->assertFormFieldExists('gemini_model', function (Select $select): bool {
            $this->assertSame([
                'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite (gemini-3.5-flash-lite) · free tier',
                'gemini-3.1-pro-preview' => 'Gemini 3.1 Pro Preview (gemini-3.1-pro-preview)',
                'gemma-4-27b-it' => 'Gemma 4 27B (gemma-4-27b-it) · free tier',
            ], $select->getOptions());

            return true;
        });

        // the lists are kept, not fetched again on every click
        Livewire::actingAs($admin)->test(ManageChatbot::class);
        $this->assertSame(1, $this->claudeModelCalls);
        Http::assertSentCount(2);

        $page->fillForm(['gemini_model' => 'gemma-4-27b-it'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('gemma-4-27b-it', app(ChatbotSettings::class)->gemini_model);
    }

    public function test_the_model_dropdown_asks_for_a_key_first_and_says_when_the_key_is_refused(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = tap(User::factory()->create())->assignRole(User::SUPER_ADMIN);
        $this->enable();

        Livewire::actingAs($admin)->test(ManageChatbot::class)
            ->assertFormFieldExists('openai_model', fn (Select $select) => $select->getOptions() === [])
            ->assertSee('Type the API key first')
            ->fillForm(['openai_key' => 'sk-wrong'])
            ->assertFormFieldExists('openai_model', fn (Select $select) => $select->getOptions() === [])
            ->assertSee('Incorrect API key provided');
    }

    public function test_common_egyptian_slips_in_a_reply_are_corrected(): void
    {
        $this->assertSame('تحب أوضحلك تفاصيل خدمة معينة؟ حابب أعرفك أكتر.', Chatbot::parse('حبك أوضحلك تفاصيل خدمة معينة؟ حببني أعرفك أكتر.')['text']);
        $this->assertSame('الشغل محبوك.', Chatbot::parse('الشغل محبوك.')['text']);
    }

    public function test_the_assistant_knows_every_office_number_and_its_whatsapp(): void
    {
        app()->setLocale('ar');
        Branch::query()->create(['key' => 'eg', 'name' => ['ar' => 'مصر', 'en' => 'Egypt'], 'phones' => ['+20 106 100 1368', '+20 106 100 1515'], 'whatsapp' => '+20 106 100 1368', 'is_active' => true, 'sort_order' => 1]);
        Branch::query()->create(['key' => 'sa', 'name' => ['ar' => 'السعودية', 'en' => 'Saudi Arabia'], 'phones' => ['+966 56 161 1117'], 'whatsapp' => '966561611117', 'is_active' => true, 'sort_order' => 2]);

        $knowledge = ChatbotKnowledge::build();

        $this->assertStringContainsString('- مصر | Phones: +20 106 100 1368, +20 106 100 1515 | WhatsApp: +201061001368', $knowledge);
        $this->assertStringContainsString('- السعودية | Phones: +966 56 161 1117 | WhatsApp: +966561611117', $knowledge);
    }

    public function test_the_starter_reference_fills_only_an_empty_knowledge_field(): void
    {
        $migration = fn () => (require database_path('settings/2026_12_31_133808_fill_chatbot_knowledge.php'))->up();
        $settings = app(ChatbotSettings::class);

        $settings->knowledge = 'مواعيد الواتساب من 10 الصبح لـ 6 المسا.';
        $settings->save();
        $migration();
        $this->assertSame('مواعيد الواتساب من 10 الصبح لـ 6 المسا.', app(ChatbotSettings::class)->refresh()->knowledge);

        $settings->knowledge = '';
        $settings->save();
        $migration();
        $knowledge = app(ChatbotSettings::class)->refresh()->knowledge;
        $this->assertStringContainsString('## إزاي العميل بيوصف احتياجه، وده يبقى أنهي خدمة', $knowledge);
        $this->assertStringContainsString('"بكام؟"', $knowledge);
    }
}
