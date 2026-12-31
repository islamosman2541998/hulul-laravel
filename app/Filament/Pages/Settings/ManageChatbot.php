<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\ChatbotSettings;
use App\Support\Chatbot\Chatbot;
use App\Support\Chatbot\ChatbotException;
use App\Support\Chatbot\ModelCatalog;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * The site chat assistant: on or off, which AI answers (Claude, ChatGPT or Gemini) with its key and model,
 * the assistant's name, greeting and quick questions, and extra information it may answer from.
 * Saved keys are never sent back to the browser: an empty key field keeps the saved key.
 */
class ManageChatbot extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = ChatbotSettings::class;

    protected static string $langKey = 'chatbot';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 14;

    /** @var array<string, array{models: array<string, array{label: string, free: bool}>, error: ?string}> this request's model lists, by provider and key */
    private array $catalogs = [];

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k, array $r = []) => __('admin.chatbot.'.$k, $r);

        return $schema->components([
            Section::make($t('status'))->schema([
                Toggle::make('enabled')->label($t('enabled'))->helperText($t('enabled_help'))->live(),
                Radio::make('provider')->label($t('provider'))->required()->inline()->live()
                    ->options(collect(ChatbotSettings::PROVIDERS)->mapWithKeys(fn (string $p) => [$p => $t('providers.'.$p)])->all()),
            ]),
            ...array_map(fn (string $provider) => $this->providerSection($provider), ChatbotSettings::PROVIDERS),
            Section::make($t('identity'))->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("name.{$l}")->label($t('name'))->required()->maxLength(40),
                    Textarea::make("welcome.{$l}")->label($t('welcome'))->required()->rows(2)->maxLength(300),
                    Repeater::make("suggestions.{$l}")->label($t('suggestions'))->helperText($t('suggestions_help'))
                        ->simple(TextInput::make('text')->label($t('suggestion'))->required()->maxLength(60))
                        ->reorderableWithDragAndDrop()->maxItems(8)->defaultItems(0)->addActionLabel($t('suggestion_add')),
                ], ['name', 'welcome']),
            ]),
            Section::make($t('knowledge'))->description($t('knowledge_help'))->schema([
                Textarea::make('knowledge')->hiddenLabel()->rows(14)->maxLength(60000)->placeholder($t('knowledge_placeholder')),
            ]),
        ]);
    }

    private function providerSection(string $provider): Section
    {
        $t = fn (string $k, array $r = []) => __('admin.chatbot.'.$k, $r);
        $saved = app(ChatbotSettings::class)->keyFor($provider);
        $isActive = fn (Get $get) => $get('provider') === $provider;

        // the provider's own list for the key in the form (typed or saved), newest first; the chosen model always stays in it
        $model = Select::make($provider.'_model')->searchable()->native(false)
            ->options(function (Get $get) use ($provider, $t): array {
                $options = collect($this->catalog($provider, $get)['models'])
                    ->map(fn (array $m, string $id) => $m['label'].($m['label'] !== $id ? ' ('.$id.')' : '').($m['free'] ? ' · '.$t('model_free') : ''))
                    ->all();
                $current = (string) $get($provider.'_model');

                return $current !== '' && ! isset($options[$current]) ? [$current => $current] + $options : $options;
            })
            ->helperText(function (Get $get) use ($provider, $t): string {
                $catalog = $this->catalog($provider, $get);

                return match (true) {
                    $catalog['error'] !== null => $t('models_failed', ['error' => Str::limit($catalog['error'], 200)]),
                    $catalog['models'] === [] => $t('models_need_key'),
                    default => $t('models_note_'.$provider),
                };
            });

        return Section::make($t('providers.'.$provider))
            ->description(fn (Get $get) => $isActive($get) ? $t('active') : null)
            ->collapsible()->collapsed(fn (Get $get) => ! $isActive($get))
            ->columns(2)
            ->schema([
                TextInput::make($provider.'_key')->label($t('api_key'))->password()->revealable()->autocomplete('new-password')->live(onBlur: true)
                    ->maxLength(500)
                    ->placeholder($saved ? $t('key_saved', ['end' => Str::substr($saved, -4)]) : null)
                    ->helperText($saved ? $t('key_keep') : $t('key_help_'.$provider))
                    ->required(fn (Get $get) => ! $saved && $get('enabled') && $isActive($get)),
                $model->label($t('model'))->required(fn (Get $get) => $get('enabled') && $isActive($get)),
                Checkbox::make($provider.'_key_remove')->label($t('key_remove'))->visible((bool) $saved),
            ]);
    }

    /**
     * The models the provider offers to the key in the form now: the typed key, else the saved one unless it is being removed.
     *
     * @return array{models: array<string, array{label: string, free: bool}>, error: ?string}
     */
    private function catalog(string $provider, Get $get): array
    {
        $typed = trim((string) $get($provider.'_key'));
        $key = $typed !== '' ? $typed : ($get($provider.'_key_remove') ? null : app(ChatbotSettings::class)->keyFor($provider));
        if (blank($key)) {
            return ['models' => [], 'error' => null];
        }

        return $this->catalogs[$provider.':'.hash('sha256', $key)] ??= rescue(
            fn () => ['models' => app(ModelCatalog::class)->models($provider, $key), 'error' => null],
            fn (\Throwable $e) => ['models' => [], 'error' => $e instanceof ChatbotException ? $e->getMessage() : 'unexpected error'],
            report: fn (\Throwable $e) => ! $e instanceof ChatbotException,
        );
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (ChatbotSettings::PROVIDERS as $provider) {
            $data[$provider.'_key'] = null;
        }

        return parent::mutateFormDataBeforeFill($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $settings = app(ChatbotSettings::class);
        foreach (ChatbotSettings::PROVIDERS as $provider) {
            $typed = trim((string) ($data[$provider.'_key'] ?? ''));
            $data[$provider.'_key'] = ! empty($data[$provider.'_key_remove']) ? null : ($typed !== '' ? $typed : $settings->keyFor($provider));
            $data[$provider.'_model'] = trim((string) ($data[$provider.'_model'] ?? ''));
            unset($data[$provider.'_key_remove']);
        }
        $data['knowledge'] = (string) ($data['knowledge'] ?? '');
        foreach (['ar', 'en'] as $locale) {
            $data['suggestions'][$locale] = collect($data['suggestions'][$locale] ?? [])->map(fn ($s) => trim((string) $s))->filter()->values()->all();
        }

        return parent::mutateFormDataBeforeSave($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label(__('admin.chatbot.test'))->icon(Heroicon::OutlinedSignal)
                ->modalDescription(__('admin.chatbot.test_help'))
                ->requiresConfirmation()
                ->action(function (): void {
                    // what is in the form now, saved or not: an empty key field means the saved key
                    $state = $this->form->getRawState();
                    $provider = (string) ($state['provider'] ?? '');
                    $typed = trim((string) ($state[$provider.'_key'] ?? ''));
                    $key = ! empty($state[$provider.'_key_remove']) ? null : ($typed !== '' ? $typed : app(ChatbotSettings::class)->keyFor($provider));
                    $model = trim((string) ($state[$provider.'_model'] ?? ''));
                    if (blank($key) || $model === '') {
                        Notification::make()->danger()->title(__('admin.chatbot.test_failed'))->body(__('admin.chatbot.test_missing'))->send();

                        return;
                    }

                    try {
                        $reply = app(Chatbot::class)->makeProvider($provider, $key, $model)->reply(
                            'You are testing the connection of a website chat assistant. Reply with one short friendly sentence in Egyptian Arabic.',
                            '',
                            [['role' => 'user', 'content' => 'أهلاً']],
                        );
                        Notification::make()->success()->title(__('admin.chatbot.test_ok'))->body(e(Str::limit($reply, 300)))->send();
                    } catch (ChatbotException $e) {
                        report($e);
                        Notification::make()->danger()->title(__('admin.chatbot.test_failed'))->body(e(Str::limit($e->getMessage(), 500)))->persistent()->send();
                    }
                }),
        ];
    }
}
