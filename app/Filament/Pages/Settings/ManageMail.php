<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\MailSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ManageMail extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = MailSettings::class;

    protected static string $langKey = 'mail_settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?int $navigationSort = 13;

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __('admin.mail_settings.'.$key);

        return $schema->components([
            Section::make($t('routing'))->schema([
                TextInput::make('sender_name')->label($t('sender_name'))->required()->maxLength(100),
                TagsInput::make('contact_recipients')->label($t('contact_recipients'))->helperText($t('recipients_help'))->placeholder('name@hululeg.com')
                    ->nestedRecursiveRules(['email'])->required(),
                TagsInput::make('start_recipients')->label($t('start_recipients'))->helperText($t('recipients_help'))->placeholder('name@hululeg.com')
                    ->nestedRecursiveRules(['email'])->required(),
                TagsInput::make('jobs_recipients')->label($t('jobs_recipients'))->helperText($t('recipients_help'))->placeholder('hr@hululeg.com')
                    ->nestedRecursiveRules(['email'])->required(),
            ]),
            Section::make($t('reply'))->schema([
                Toggle::make('auto_reply_enabled')->label($t('auto_reply_enabled')),
                TextInput::make('auto_reply_subject.ar')->label($t('subject_ar'))->required(),
                TextInput::make('auto_reply_subject.en')->label($t('subject_en'))->required(),
                Textarea::make('auto_reply_body.ar')->label($t('body_ar'))->required(),
                Textarea::make('auto_reply_body.en')->label($t('body_en'))->required(),
            ]),
            Section::make($t('privacy'))->schema([
                TextInput::make('ip_retention_days')->label($t('ip_retention_days'))->integer()->minValue(1)->maxValue(365)->required(),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_mail')->label(__('admin.mail_settings.test'))->icon(Heroicon::OutlinedPaperAirplane)
                ->requiresConfirmation()
                ->modalDescription(fn (): string => __('admin.mail_settings.test_to').' '.implode('، ', $this->testRecipients()))
                ->action(function (): void {
                    $sent = [];
                    $failed = [];
                    foreach ($this->testRecipients() as $email) {
                        try {
                            Mail::raw(__('admin.mail_settings.test_body'), fn ($message) => $message
                                ->to($email)->subject(__('admin.mail_settings.test_subject')));
                            $sent[] = $email;
                        } catch (Throwable $e) {
                            report($e);
                            $failed[] = $email.': '.$e->getMessage();
                        }
                    }
                    if ($sent) {
                        Notification::make()->success()->title(__('admin.mail_settings.test_sent'))->body(implode('<br>', $sent))->send();
                    }
                    if ($failed) {
                        Notification::make()->danger()->title(__('admin.mail_settings.test_failed'))->body(implode('<br>', array_map('e', $failed)))->persistent()->send();
                    }
                }),
        ];
    }

    /** Saved recipients of both forms; falls back to the signed-in user. */
    private function testRecipients(): array
    {
        $settings = app(MailSettings::class);
        $emails = array_values(array_unique(array_filter(
            [...$settings->contact_recipients, ...$settings->start_recipients],
            fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL),
        )));

        return $emails ?: [auth()->user()->email];
    }
}
