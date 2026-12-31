<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\SeoSettings;
use App\Support\Sitemap;
use App\Support\Uploads;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/** Site-wide SEO (spec 6.3, 7.11): titles, default description, organization, verification, robots, IndexNow, llms.txt. */
class ManageSeo extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = SeoSettings::class;

    protected static string $langKey = 'seo';

    protected static ?string $group = 'seo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.seo.'.$k);

        return $schema->components([
            Section::make($t('titles'))->description($t('titles_help'))->columns(2)->schema([
                TextInput::make('title_template')->label($t('title_template'))->helperText($t('title_template_help'))->required()
                    ->rule('regex:/%title%/')->maxLength(80),
                TextInput::make('separator')->label($t('separator'))->required()->maxLength(10)
                    ->dehydrateStateUsing(fn ($state) => $state)->trim(false),
                Lang::tabs(fn (string $l) => [
                    TextInput::make("site_name.{$l}")->label($t('site_name'))->required()->maxLength(60),
                    Textarea::make("default_description.{$l}")->label($t('default_description'))->helperText($t('default_description_help'))
                        ->rows(3)->maxLength(200)->required()->hint(fn (?string $state) => mb_strlen((string) $state).' / 160'),
                ], ['site_name', 'default_description'], key: 'seo-site')->columnSpanFull(),
                TextInput::make('alternate_name')->label($t('alternate_name'))->helperText($t('alternate_name_help'))->maxLength(60),
            ]),
            Section::make($t('home'))->description($t('home_help'))->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("home_title.{$l}")->label($t('home_title'))->required()->maxLength(70)->live(debounce: 600)
                        ->hint(fn (?string $state) => mb_strlen((string) $state).' / 60'),
                    Textarea::make("home_description.{$l}")->label($t('home_description'))->rows(3)->required()->maxLength(200)->live(debounce: 600)
                        ->hint(fn (?string $state) => mb_strlen((string) $state).' / 160'),
                ], ['home_title', 'home_description'], key: 'seo-home'),
            ]),
            Section::make($t('organization'))->description($t('organization_help'))->columns(2)->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("org_name.{$l}")->label($t('org_name'))->required()->maxLength(100),
                ], ['org_name'], key: 'seo-org')->columnSpanFull(),
                FileUpload::make('org_logo')->label($t('org_logo'))->helperText($t('org_logo_help'))->image()
                    ->disk('public')->directory('branding')->maxSize(Uploads::kb(4096))->columnSpanFull(),
                TextInput::make('org_email')->label($t('org_email'))->helperText($t('org_contact_help'))->email(),
                TextInput::make('org_phone')->label($t('org_phone'))->tel(),
            ]),
            Section::make($t('verification'))->description($t('verification_help'))->columns(3)->collapsed()->schema([
                TextInput::make('google_verification')->label('Google Search Console')->maxLength(120),
                TextInput::make('bing_verification')->label('Bing Webmaster Tools')->maxLength(120),
                TextInput::make('yandex_verification')->label('Yandex')->maxLength(120),
            ]),
            Section::make($t('crawling'))->collapsed()->schema([
                Textarea::make('robots_extra')->label($t('robots_extra'))->helperText($t('robots_extra_help'))->rows(4)
                    ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family:monospace']),
                Toggle::make('indexnow_enabled')->label($t('indexnow'))->helperText($t('indexnow_help'))->live(),
                Placeholder::make('indexnow_key_view')->label($t('indexnow_key'))
                    ->content(fn (Get $get) => new HtmlString('<code dir="ltr">'.e(url($get('indexnow_key').'.txt')).'</code>'))
                    ->visible(fn (Get $get) => (bool) $get('indexnow_enabled')),
                Textarea::make('llms_txt')->label($t('llms'))->helperText($t('llms_help'))->rows(8)
                    ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family:monospace']),
                Placeholder::make('links')->label($t('files'))->content(new HtmlString(collect(['sitemap.xml', 'robots.txt', 'llms.txt'])
                    ->map(fn ($f) => '<a href="'.e(url($f)).'" target="_blank" style="text-decoration:underline;margin-inline-end:16px" dir="ltr">/'.$f.'</a>')->join(''))),
            ]),
        ]);
    }

    protected function afterSave(): void
    {
        Sitemap::flush();
    }
}
