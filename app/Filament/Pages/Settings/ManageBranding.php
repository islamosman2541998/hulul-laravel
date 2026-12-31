<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\BrandingSettings;
use App\Support\Favicons;
use App\Support\Uploads;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Brand files (spec 6.1, 6.2): one square image for every icon, the browser color, the default share image. */
class ManageBranding extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = BrandingSettings::class;

    protected static string $langKey = 'branding';

    protected static ?string $group = 'seo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 2;

    private ?string $faviconBefore = null;

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.branding.'.$k);

        return $schema->components([
            Section::make($t('icons'))->description($t('icons_help'))->columns(2)->schema([
                FileUpload::make('favicon')->label($t('favicon'))->helperText($t('favicon_help'))->image()
                    ->imageEditor()->imageCropAspectRatio('1:1')->disk('public')->directory('branding')->maxSize(Uploads::kb(4096)),
                ColorPicker::make('theme_color')->label($t('theme_color'))->helperText($t('theme_color_help'))->required()
                    ->regex('/^#[0-9a-fA-F]{6}$/'),
            ]),
            Section::make($t('share'))->description($t('share_help'))->schema([
                FileUpload::make('default_og')->label($t('default_og'))->helperText($t('default_og_help'))->image()
                    ->imageEditor()->imageEditorAspectRatios([null, '1:1', '1.91:1'])
                    ->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')
                    ->disk('public')->directory('branding')->maxSize(Uploads::kb(10240)),
            ]),
        ]);
    }

    protected function beforeSave(): void
    {
        $this->faviconBefore = app(BrandingSettings::class)->favicon;
    }

    protected function afterSave(): void
    {
        $branding = app(BrandingSettings::class);
        $branding->refresh();
        if ($branding->favicon !== $this->faviconBefore || ! Favicons::exists()) {
            Favicons::generate();
        }
    }
}
