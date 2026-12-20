<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\HomeSettings;
use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Home page (spec 7.4): order and show/hide of sections, headings, how many items and which ones, numbers. */
class ManageHome extends SettingsBase
{
    protected static string $settings = HomeSettings::class;

    protected static string $langKey = 'home';

    protected static ?string $group = 'content';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 2;

    protected static array $media = [
        'about_video' => ['video/mp4', 'video/webm'],
        'about_poster' => ['image/jpeg', 'image/png', 'image/webp'],
        'about_image_ar' => ['image/jpeg', 'image/png', 'image/webp'],
        'about_image_en' => ['image/jpeg', 'image/png', 'image/webp'],
    ];

    /** sections that have their own heading texts */
    private const HEADED = ['services', 'work', 'clients', 'faq', 'testi', 'cta'];

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.home.'.$k);
        $s = fn (string $k) => __('admin.home.sections_list.'.$k);

        return $schema->components([
            Tabs::make('home')->persistTabInQueryString()->columnSpanFull()->tabs([
                Tab::make($t('tab_sections'))->icon(Heroicon::OutlinedQueueList)->schema([
                    Section::make($t('sections'))->description($t('sections_help'))->schema([
                        Repeater::make('sections')->hiddenLabel()
                            ->schema([
                                Hidden::make('key'),
                                Toggle::make('visible')->label($t('visible'))->inline()
                                    ->helperText(fn (Get $get): ?string => $get('key') === 'testi' ? $t('testimonials_visibility_help') : null),
                            ])
                            ->itemLabel(fn (array $state) => $s($state['key'] ?? ''))
                            ->addable(false)->deletable(false)->reorderableWithDragAndDrop()->collapsible(false),
                    ]),
                ]),
                Tab::make($t('tab_headings'))->icon(Heroicon::OutlinedLanguage)->schema([
                    Lang::tabs(fn (string $l) => array_map(fn (string $key) => Fieldset::make($s($key))->columns(1)->schema([
                        TextInput::make("headings.{$key}.eyebrow.{$l}")->label($t('eyebrow')),
                        TextInput::make("headings.{$key}.title.{$l}")->label($t('heading')),
                        Textarea::make("headings.{$key}.text.{$l}")->label($t('text'))->rows(2),
                    ]), self::HEADED), key: 'headings-tabs'),
                ]),
                Tab::make($t('tab_content'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->schema([
                    Section::make($s('services'))->columns(2)->schema([
                        TextInput::make('services_count')->label($t('count'))->helperText($t('featured_help'))->numeric()->minValue(1)->maxValue(20)->required(),
                    ]),
                    Section::make($s('work'))->columns(2)->schema([
                        TextInput::make('work_count')->label($t('count'))->helperText($t('featured_help'))->numeric()->minValue(1)->maxValue(30)->required(),
                    ]),
                    // both sets of fields stay on the page (only the chosen one shows on the site), so switching keeps the other's files
                    Section::make($t('about_video'))->description($t('about_video_help'))->schema([
                        ToggleButtons::make('about_media')->label($t('about_media'))->inline()->required()
                            ->options(['none' => $t('about_media_none'), 'image' => $t('about_media_image'), 'video' => $t('about_media_video')])
                            ->icons(['none' => Heroicon::OutlinedNoSymbol, 'image' => Heroicon::OutlinedPhoto, 'video' => Heroicon::OutlinedFilm]),
                        Fieldset::make($t('about_media_image'))->columns(1)->schema([
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                static::mediaField('about_image_ar', $t('about_image_ar'), self::$media['about_image_ar'], 'settings/about'),
                                static::mediaField('about_image_en', $t('about_image_en'), self::$media['about_image_en'], 'settings/about'),
                            ]),
                        ]),
                        Fieldset::make($t('about_media_video'))->columns(1)->schema([
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                static::mediaField('about_video', $t('about_video_file'), self::$media['about_video'], 'settings/about'),
                                static::mediaField('about_poster', $t('about_poster'), self::$media['about_poster'], 'settings/about'),
                            ]),
                        ]),
                    ]),
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        Section::make($s('faq'))->schema([
                            TextInput::make('faq_count')->label($t('count'))->numeric()->minValue(1)->maxValue(30)->required(),
                        ]),
                        Section::make($s('testi'))->schema([
                            TextInput::make('testi_count')->label($t('count'))->numeric()->minValue(1)->maxValue(30)->required(),
                            TextInput::make('testi_interval')->label($t('testi_interval'))->numeric()->minValue(2)->maxValue(20)->suffix($t('seconds'))->required(),
                        ]),
                        Section::make($s('clients'))->schema([
                            ToggleButtons::make('clients_layout')->label($t('clients_layout'))->inline()->required()->live()
                                ->options(['marquee' => $t('layout_marquee'), 'grid' => $t('layout_grid')])
                                ->icons(['marquee' => Heroicon::OutlinedArrowsRightLeft, 'grid' => Heroicon::OutlinedSquares2x2]),
                            TextInput::make('clients_grid_count')->label($t('clients_grid_count'))->helperText($t('clients_grid_count_help'))
                                ->numeric()->integer()->minValue(1)->maxValue(500)->required()
                                ->dehydratedWhenHidden()->visible(fn (Get $get) => $get('clients_layout') === 'grid'),
                            TextInput::make('clients_speed')->label($t('clients_speed'))->helperText($t('clients_speed_help'))->numeric()->minValue(10)->maxValue(200)->suffix($t('seconds'))->required()
                                ->dehydratedWhenHidden()->visible(fn (Get $get) => $get('clients_layout') !== 'grid'),
                            Toggle::make('clients_second_row')->label($t('clients_second_row'))
                                ->dehydratedWhenHidden()->visible(fn (Get $get) => $get('clients_layout') !== 'grid'),
                        ]),
                    ]),
                ]),
                Tab::make($t('tab_numbers'))->icon(Heroicon::OutlinedChartBar)->schema([
                    Section::make($t('numbers'))->description($t('numbers_help'))->schema([
                        Repeater::make('numbers')->hiddenLabel()
                            ->schema([
                                TextInput::make('prefix')->label($t('prefix'))->maxLength(3),
                                TextInput::make('value')->label($t('value'))->numeric()->required(),
                                TextInput::make('suffix')->label($t('suffix'))->maxLength(3),
                                TextInput::make('label.ar')->label($t('label').' ('.__('admin.lang.ar').')')->required(),
                                TextInput::make('label.en')->label($t('label').' ('.__('admin.lang.en').')'),
                            ])
                            ->columns(5)->maxItems(4)->reorderableWithDragAndDrop()
                            ->itemLabel(fn (array $state) => ($state['prefix'] ?? '').($state['value'] ?? '').($state['suffix'] ?? '')),
                    ]),
                ]),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);
        foreach (['sections', 'numbers'] as $k) {
            $data[$k] = array_values($data[$k] ?? []);
        }
        foreach (['services_count', 'work_count', 'faq_count', 'testi_count', 'testi_interval', 'clients_speed', 'clients_grid_count'] as $k) {
            $data[$k] = (int) $data[$k];
        }
        foreach ($data['numbers'] as &$n) {
            $n['value'] = (int) $n['value'];
            $n['prefix'] ??= '';
            $n['suffix'] ??= '';
        }

        return $data;
    }
}
