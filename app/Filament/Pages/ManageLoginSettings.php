<?php

namespace App\Filament\Pages;

use App\Settings\LoginSettings;
use App\Support\Uploads;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Spec 7.2: login page background + card, with a live preview. Super Admin by default (permission View:ManageLoginSettings). */
class ManageLoginSettings extends SettingsPage
{
    use HasPageShield;

    protected static string $settings = LoginSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static ?int $navigationSort = 90;

    /** keys the preview needs */
    private const PREVIEW_KEYS = [
        'bg_type', 'bg_image', 'bg_video', 'bg_color', 'gradient_from', 'gradient_to', 'gradient_angle',
        'overlay_color', 'overlay_opacity', 'bg_blur', 'card_position', 'card_width', 'card_color',
        'card_color_dark', 'card_opacity', 'card_blur', 'card_radius', 'card_shadow', 'logo', 'title', 'subtitle', 'welcome',
    ];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.login_settings.nav');
    }

    public function getTitle(): string
    {
        return __('admin.login_settings.title');
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __("admin.login_settings.{$key}");
        $is = fn (string ...$types) => fn (Get $get) => in_array($get('bg_type'), $types, true);

        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 5])->columnSpanFull()->schema([
                Grid::make(1)->columnSpan(['xl' => 3])->schema([
                    Section::make($t('background'))
                        ->icon(Heroicon::OutlinedPhoto)
                        ->columns(2)
                        ->schema([
                            ToggleButtons::make('bg_type')
                                ->label($t('bg_type'))
                                ->options([
                                    'image' => $t('type_image'),
                                    'video' => $t('type_video'),
                                    'gradient' => $t('type_gradient'),
                                    'color' => $t('type_color'),
                                ])
                                ->icons([
                                    'image' => Heroicon::OutlinedPhoto,
                                    'video' => Heroicon::OutlinedFilm,
                                    'gradient' => Heroicon::OutlinedSwatch,
                                    'color' => Heroicon::OutlinedPaintBrush,
                                ])
                                ->inline()
                                ->required()
                                ->live()
                                ->columnSpanFull(),
                            FileUpload::make('bg_image')
                                ->label($t('bg_image'))
                                ->helperText($t('bg_image_help'))
                                ->image()
                                ->imageEditor()
                                ->disk('public')
                                ->directory('settings/login')
                                ->maxSize(Uploads::kb(10240))
                                ->visible($is('image'))
                                ->live()
                                ->columnSpanFull(),
                            FileUpload::make('bg_video')
                                ->label($t('bg_video'))
                                ->helperText($t('bg_video_help'))
                                ->acceptedFileTypes(['video/mp4', 'video/webm'])
                                ->disk('public')
                                ->directory('settings/login')
                                ->maxSize(Uploads::kb(51200))
                                ->visible($is('video'))
                                ->live()
                                ->columnSpanFull(),
                            ColorPicker::make('bg_color')
                                ->label($t('bg_color'))
                                ->helperText($t('bg_color_help'))
                                ->required()
                                ->live()
                                ->visible($is('color', 'image', 'video')),
                            ColorPicker::make('gradient_from')->label($t('gradient_from'))->required()->live()->visible($is('gradient')),
                            ColorPicker::make('gradient_to')->label($t('gradient_to'))->required()->live()->visible($is('gradient')),
                            Slider::make('gradient_angle')->label($t('gradient_angle'))->range(0, 360)->step(5)->tooltips()->live()->visible($is('gradient')),
                            ColorPicker::make('overlay_color')->label($t('overlay_color'))->required()->live(),
                            Slider::make('overlay_opacity')->label($t('overlay_opacity'))->range(0, 100)->step(1)->tooltips()->live(),
                            Slider::make('bg_blur')->label($t('bg_blur'))->range(0, 30)->step(1)->tooltips()->live(),
                        ]),

                    Section::make($t('card'))
                        ->icon(Heroicon::OutlinedRectangleGroup)
                        ->columns(2)
                        ->schema([
                            ToggleButtons::make('card_position')
                                ->label($t('card_position'))
                                ->options([
                                    'start' => $t('pos_start'),
                                    'center' => $t('pos_center'),
                                    'end' => $t('pos_end'),
                                ])
                                ->inline()
                                ->required()
                                ->live()
                                ->columnSpanFull(),
                            Slider::make('card_width')->label($t('card_width'))->range(340, 640)->step(10)->tooltips()->live(),
                            Slider::make('card_radius')->label($t('card_radius'))->range(0, 40)->step(1)->tooltips()->live(),
                            ColorPicker::make('card_color')->label($t('card_color'))->required()->live(),
                            ColorPicker::make('card_color_dark')->label($t('card_color_dark'))->required()->live(),
                            Slider::make('card_opacity')->label($t('card_opacity'))->range(30, 100)->step(1)->tooltips()->live(),
                            Slider::make('card_blur')->label($t('card_blur'))->helperText($t('card_blur_help'))->range(0, 30)->step(1)->tooltips()->live(),
                            Toggle::make('card_shadow')->label($t('card_shadow'))->live()->columnSpanFull(),
                        ]),

                    Section::make($t('content'))
                        ->icon(Heroicon::OutlinedLanguage)
                        ->schema([
                            FileUpload::make('logo')
                                ->label($t('logo'))
                                ->helperText($t('logo_help'))
                                ->image()
                                ->disk('public')
                                ->directory('settings/login')
                                ->maxSize(Uploads::kb(2048))
                                ->live(),
                            Tabs::make('texts')->tabs(
                                collect(['ar' => 'العربية', 'en' => 'English'])->map(fn ($label, $locale) => Tab::make($label)->schema([
                                    TextInput::make("title.{$locale}")->label($t('title_field'))->maxLength(80)->live(onBlur: true),
                                    TextInput::make("subtitle.{$locale}")->label($t('subtitle_field'))->maxLength(140)->live(onBlur: true),
                                    Textarea::make("welcome.{$locale}")->label($t('welcome_field'))->helperText($t('welcome_help'))->rows(2)->maxLength(300)->live(onBlur: true),
                                ]))->values()->all()
                            ),
                        ]),
                ]),

                Section::make($t('preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->description($t('preview_help'))
                    ->columnSpan(['xl' => 2])
                    ->schema([
                        View::make('filament.login.preview')
                            ->viewData(fn (Get $get): array => [
                                's' => collect(self::PREVIEW_KEYS)->mapWithKeys(fn ($k) => [$k => $get($k)])->all(),
                            ]),
                    ]),
            ]),
        ]);
    }
}
