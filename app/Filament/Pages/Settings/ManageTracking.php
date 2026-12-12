<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\TrackingSettings;
use BackedEnum;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageTracking extends SettingsBase
{
    protected static string $settings = TrackingSettings::class;

    protected static string $langKey = 'tracking';

    protected static ?string $group = 'marketing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function form(Schema $schema): Schema
    {
        $platforms = [
            'gtm' => '^GTM-[A-Z0-9]+$',
            'ga4' => '^G-[A-Z0-9]+$',
            'google_ads' => '^AW-[0-9]+$',
            'meta' => '^[0-9]+$',
            'tiktok' => '^[A-Z0-9]+$',
            'snapchat' => '^[a-fA-F0-9-]{36}$',
            'x' => '^[a-zA-Z0-9]+$',
            'linkedin' => '^[0-9]+$',
            'pinterest' => '^[0-9]+$',
            'clarity' => '^[a-zA-Z0-9]+$',
        ];

        $sections = [];
        foreach ($platforms as $key => $pattern) {
            $sections[] = Section::make(__('admin.tracking.platforms.'.$key))->columns(2)->schema([
                Toggle::make("platforms.{$key}.enabled")->label(__('admin.tracking.enabled')),
                TextInput::make("platforms.{$key}.id")->label(__('admin.tracking.id'))
                    ->regex('/'.$pattern.'/')->required(fn (Get $get) => (bool) $get("platforms.{$key}.enabled")),
            ]);
        }

        return $schema->components([
            Section::make(__('admin.tracking.privacy'))->schema([
                Toggle::make('cookie_banner_enabled')->label(__('admin.tracking.cookie_banner_enabled'))
                    ->helperText(__('admin.tracking.cookie_help')),
            ]),
            Placeholder::make('duplication_warning')->hiddenLabel()->content(__('admin.tracking.duplication_warning'))
                ->visible(fn (Get $get) => (bool) $get('platforms.gtm.enabled') && collect(['ga4', 'google_ads', 'meta', 'tiktok', 'snapchat', 'x', 'linkedin', 'pinterest', 'clarity'])
                    ->contains(fn ($platform) => (bool) $get("platforms.{$platform}.enabled"))),
            ...$sections,
            Section::make(__('admin.tracking.google_ads_labels'))->columns(2)->schema([
                TextInput::make('google_ads_lead_label')->label(__('admin.tracking.lead_label'))->maxLength(100)
                    ->helperText(__('admin.tracking.label_help')),
                TextInput::make('google_ads_whatsapp_label')->label(__('admin.tracking.whatsapp_label'))->maxLength(100),
            ]),
            Section::make(__('admin.tracking.event_ids'))->columns(2)->schema([
                TextInput::make('x_lead_event_id')->label('X Lead Event ID')->regex('/^tw-[a-zA-Z0-9-]+$/'),
                TextInput::make('x_contact_event_id')->label('X Contact Event ID')->regex('/^tw-[a-zA-Z0-9-]+$/'),
                TextInput::make('linkedin_lead_conversion_id')->label('LinkedIn Lead Conversion ID')->numeric(),
                TextInput::make('linkedin_contact_conversion_id')->label('LinkedIn Contact Conversion ID')->numeric(),
            ])->description(__('admin.tracking.event_ids_help')),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach ([
            'google_ads_lead_label',
            'google_ads_whatsapp_label',
            'x_lead_event_id',
            'x_contact_event_id',
            'linkedin_lead_conversion_id',
            'linkedin_contact_conversion_id',
        ] as $field) {
            $data[$field] = (string) ($data[$field] ?? '');
        }

        return parent::mutateFormDataBeforeSave($data);
    }
}
