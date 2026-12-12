<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\MailSettings;
use BackedEnum;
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
                TagsInput::make('contact_recipients')->label($t('contact_recipients'))
                    ->nestedRecursiveRules(['email'])->required(),
                TagsInput::make('start_recipients')->label($t('start_recipients'))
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
                ->action(function (): void {
                    try {
                        Mail::raw(__('admin.mail_settings.test_body'), fn ($message) => $message
                            ->to(auth()->user()->email)->subject(__('admin.mail_settings.test_subject')));
                        Notification::make()->success()->title(__('admin.mail_settings.test_sent'))->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title(__('admin.mail_settings.test_failed'))->body($e->getMessage())->send();
                    }
                }),
        ];
    }
}
