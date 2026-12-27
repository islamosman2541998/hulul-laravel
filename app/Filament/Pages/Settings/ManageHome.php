<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\HomeSettings;
use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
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

    /** icons a "Why Hulul" card can use (App\Support\Icons) */
    public const WHY_ICONS = ['globe', 'team', 'search', 'steps', 'chart', 'sliders', 'check', 'link', 'site', 'doc'];

    /** lists inside the home 2027 sections: [setting => [lists]] (the repeaters' keys are dropped on save) */
    private const BLOCK_LISTS = ['mission' => ['words'], 'audiences' => ['items'], 'success' => ['items'], 'ads' => ['items'], 'why' => ['items'], 'engage' => ['models', 'steps']];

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
                Tab::make($t('tab_blocks'))->icon(Heroicon::OutlinedSparkles)->schema(self::blocksSchema()),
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

    /**
     * Arabic and English fields of one text, side by side.
     *
     * @return array<int, TextInput|Textarea>
     */
    private static function pair(string $name, string $label, bool $long = false, bool $required = false): array
    {
        return array_map(function (string $l) use ($name, $label, $long, $required) {
            $path = $name === '' ? $l : "{$name}.{$l}";
            $field = $long ? Textarea::make($path)->rows(3) : TextInput::make($path);

            return $field->label($label.' ('.__('admin.lang.'.$l).')')->required($required && $l === 'ar')
                ->extraInputAttributes(['dir' => $l === 'ar' ? 'rtl' : 'ltr']);
        }, ['ar', 'en']);
    }

    /** a list of items inside a section (cards, steps, numbers) */
    private static function list(string $name, array $schema, string $titleField, int $max): Repeater
    {
        return Repeater::make($name)->label(__('admin.home.blocks.items'))
            ->schema([Grid::make(['default' => 1, 'md' => 2])->schema($schema)])
            ->reorderableWithDragAndDrop()->collapsible()->collapsed()->maxItems($max)->minItems(1)
            ->itemLabel(fn (array $state): ?string => data_get($state, $titleField.'.ar') ?: data_get($state, $titleField.'.en') ?: data_get($state, $titleField));
    }

    /**
     * The six home 2027 sections (designer brief): texts in both languages and their cards.
     * Their order and show/hide are in the sections tab.
     *
     * @return array<int, Section>
     */
    private static function blocksSchema(): array
    {
        $b = fn (string $k) => __('admin.home.blocks.'.$k);
        $s = fn (string $k) => __('admin.home.sections_list.'.$k);
        $head = fn (string $key, bool $text = false) => [
            ...self::pair("{$key}.eyebrow", $b('eyebrow')),
            ...self::pair("{$key}.title", $b('title'), required: true),
            ...($text ? self::pair("{$key}.text", $b('text'), true) : []),
        ];
        $section = fn (string $key, array $schema) => Section::make($s($key))->description($b($key.'_help'))
            ->collapsible()->collapsed()->columns(['default' => 1, 'md' => 2])->schema($schema);

        return [
            $section('mission', [
                ...self::pair('mission.eyebrow', $b('eyebrow')),
                self::list('mission.words', self::pair('', $b('word'), required: true), 'ar', 6)->label($b('words'))->columnSpanFull(),
                ...self::pair('mission.text', $b('text'), true),
                ...self::pair('mission.tagline', $b('tagline')),
            ]),
            $section('audiences', [
                ...$head('audiences'),
                self::list('audiences.items', [
                    TextInput::make('tag')->label($b('tag'))->helperText($b('tag_help'))->extraInputAttributes(['dir' => 'ltr'])->columnSpanFull(),
                    ...self::pair('title', $b('card_title'), required: true),
                    ...self::pair('text', $b('text'), true),
                ], 'title', 8)->columnSpanFull(),
                ...self::pair('audiences.note', $b('note')),
            ]),
            $section('success', [
                ...$head('success', true),
                self::list('success.items', [
                    TextInput::make('stat')->label($b('stat'))->helperText($b('stat_help'))->required()->maxLength(12)->extraInputAttributes(['dir' => 'ltr'])->columnSpanFull(),
                    ...self::pair('stat_label', $b('stat_label')),
                    ...self::pair('title', $b('card_title'), required: true),
                    ...self::pair('sector', $b('sector')),
                    ...self::pair('period', $b('period')),
                ], 'title', 8)->columnSpanFull(),
                ...self::pair('success.button', $b('button')),
                TextInput::make('success.url')->label($b('url'))->helperText($b('success_url_help'))->columnSpanFull(),
            ]),
            $section('ads', [
                ...$head('ads'),
                self::list('ads.items', [
                    Grid::make(3)->columnSpanFull()->schema([
                        TextInput::make('prefix')->label(__('admin.home.prefix'))->maxLength(3),
                        TextInput::make('value')->label(__('admin.home.value'))->helperText($b('value_help'))->numeric()->required(),
                        TextInput::make('suffix')->label(__('admin.home.suffix'))->maxLength(4),
                    ]),
                    ...self::pair('label', __('admin.home.label'), required: true),
                ], 'label', 9)->itemLabel(fn (array $state): string => ($state['prefix'] ?? '').($state['value'] ?? '').($state['suffix'] ?? ''))->columnSpanFull(),
                ...self::pair('ads.note', $b('note')),
            ]),
            $section('why', [
                ...$head('why'),
                self::list('why.items', [
                    Select::make('icon')->label($b('icon'))->required()->native(false)->columnSpanFull()
                        ->options(collect(self::WHY_ICONS)->mapWithKeys(fn (string $i) => [$i => __('admin.home.blocks.icons.'.$i)])->all()),
                    ...self::pair('title', $b('card_title'), required: true),
                    ...self::pair('text', $b('text'), true),
                ], 'title', 9)->columnSpanFull(),
            ]),
            $section('engage', [
                ...$head('engage'),
                ...self::pair('engage.models_title', $b('models_title')),
                self::list('engage.models', [...self::pair('title', $b('card_title'), required: true), ...self::pair('text', $b('text'), true)], 'title', 6)->label($b('models'))->columnSpanFull(),
                ...self::pair('engage.steps_title', $b('steps_title')),
                self::list('engage.steps', [...self::pair('title', $b('card_title'), required: true), ...self::pair('text', $b('text'), true)], 'title', 6)->label($b('steps'))->columnSpanFull(),
                ...self::pair('engage.button', $b('button')),
                TextInput::make('engage.url')->label($b('url'))->helperText($b('engage_url_help'))->columnSpanFull(),
            ]),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);
        foreach (self::BLOCK_LISTS as $block => $lists) {
            foreach ($lists as $list) {
                $data[$block][$list] = array_values($data[$block][$list] ?? []);
            }
        }
        foreach ($data['ads']['items'] as &$item) {
            $item['value'] = (string) ($item['value'] ?? '0');
            $item['prefix'] ??= '';
            $item['suffix'] ??= '';
        }
        unset($item);
        foreach (['success', 'engage'] as $block) {
            $data[$block]['url'] = filled($data[$block]['url'] ?? null) ? trim($data[$block]['url']) : null;
        }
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
