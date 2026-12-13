<?php

namespace App\Filament\Resources\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ProjectHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Project;
use App\Models\Testimonial;
use App\Support\Front;
use App\Support\Uploads;
use BackedEnum;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Works (spec 4): data, card cover by type, the media list, links, extra blocks for the detail page, SEO. */
class ProjectResource extends ContentResource
{
    protected static ?string $model = Project::class;

    protected static string $langKey = 'projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    private const IMAGE = ['image/jpeg', 'image/png', 'image/webp'];

    private const VIDEO = ['video/mp4', 'video/webm'];

    public static function getNavigationBadge(): ?string
    {
        $count = Project::query()->where('needs_review', true)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('admin.common.needs_review');
    }

    public static function types(): array
    {
        return collect(Project::TYPES)->mapWithKeys(fn ($t) => [$t => __('admin.projects.types.'.$t)])->all();
    }

    private static function t(string $key): string
    {
        return __('admin.projects.'.$key);
    }

    /** The cover mode in effect: the chosen one, or the default for the type. */
    private static function modeOf(Get $get): string
    {
        return $get('cover_mode') ?: Project::defaultCoverMode($get('type'));
    }

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Tabs::make('project')->persistTabInQueryString()->tabs([
                Tab::make(self::t('tab_data'))->icon(Heroicon::OutlinedDocumentText)->schema(self::dataTab()),
                Tab::make(self::t('tab_cover'))->icon(Heroicon::OutlinedPhoto)->schema(self::coverTab()),
                Tab::make(self::t('tab_media'))->icon(Heroicon::OutlinedRectangleStack)
                    ->badge(fn (Get $get) => count($get('media_items') ?? []) ?: null)->schema([self::mediaList()]),
                Tab::make(self::t('tab_links'))->icon(Heroicon::OutlinedLink)->schema(self::linksTab()),
                Tab::make(self::t('tab_details'))->icon(Heroicon::OutlinedSquaresPlus)->schema([self::extraBlocks()]),
                Tab::make(__('admin.common.seo'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([ContentForm::seo('title', 'summary')->collapsed(false)]),
            ]),
        ], [
            Section::make(self::t('preview'))->description(self::t('preview_help'))->schema([
                View::make('filament.project-card-preview')->viewData(fn (Get $get) => ['state' => self::previewState($get)]),
            ]),
            ContentForm::publishing(extra: [
                Toggle::make('needs_review')->label(__('admin.common.needs_review'))->helperText(__('admin.common.needs_review_help')),
            ]),
        ]);
    }

    private static function dataTab(): array
    {
        return [
            Lang::tabs(fn (string $l) => [
                ContentForm::title('title', $l, self::t('title'))->live(onBlur: true),
                TextInput::make("client_name.{$l}")->label(self::t('client_name'))->maxLength(120),
                Textarea::make("summary.{$l}")->label(self::t('summary'))->rows(3)->maxLength(600),
            ], ['title']),
            Grid::make(2)->schema([
                ContentForm::slug('projects'),
                Select::make('type')->label(self::t('type'))->options(self::types())->required()->native(false)->live()
                    // the cover follows the type while it is still the old type's default (a chosen cover is kept)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?string $old) {
                        $mode = $get('cover_mode');
                        if (blank($mode) || $mode === Project::defaultCoverMode($old)) {
                            $set('cover_mode', Project::defaultCoverMode($state));
                        }
                    }),
                Select::make('services')->label(self::t('services'))->relationship('services', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                TextInput::make('year')->label(self::t('year'))->numeric()->minValue(2000)->maxValue(2100),
            ]),
        ];
    }

    private static function coverTab(): array
    {
        $is = fn (string ...$modes) => fn (Get $get) => in_array(self::modeOf($get), $modes, true);

        return [
            ToggleButtons::make('cover_mode')->label(self::t('cover_mode'))->helperText(self::t('cover_mode_help'))
                ->options(collect(Project::COVER_MODES)->mapWithKeys(fn ($m) => [$m => self::t('cover_modes.'.$m)])->all())
                ->icons(['website' => Heroicon::OutlinedComputerDesktop, 'video_crop' => Heroicon::OutlinedScissors, 'video_blur' => Heroicon::OutlinedFilm, 'image' => Heroicon::OutlinedPhoto, 'brand_logo' => Heroicon::OutlinedSwatch])
                ->inline()->live()
                ->afterStateHydrated(function (ToggleButtons $component, $state, Get $get) {
                    if (blank($state)) {
                        $component->state(Project::defaultCoverMode($get('type')));
                    }
                }),

            SpatieMediaLibraryFileUpload::make('cover_screenshot')->label(self::t('cover_screenshot'))->helperText(self::t('cover_screenshot_help'))
                ->collection('cover_screenshot')->acceptedFileTypes(self::IMAGE)->maxSize(Uploads::kb(10240))->live()
                ->visible($is('website')),

            SpatieMediaLibraryFileUpload::make('cover_video')->label(self::t('cover_video'))->helperText(self::t('cover_video_help'))
                ->collection('cover_video')->acceptedFileTypes(self::VIDEO)->maxSize(Uploads::kb(51200))->live()
                ->visible($is('video_crop', 'video_blur')),
            SpatieMediaLibraryFileUpload::make('cover_poster')->label(self::t('cover_poster'))->helperText(self::t('cover_poster_help'))
                ->collection('cover_poster')->acceptedFileTypes(self::IMAGE)->maxSize(Uploads::kb(10240))->live()
                ->required(fn (Get $get) => filled($get('cover_video')) && $is('video_crop', 'video_blur')($get))
                ->visible($is('video_crop', 'video_blur')),

            SpatieMediaLibraryFileUpload::make('cover_image')->label(self::t('cover_image'))->helperText(self::t('cover_image_help'))
                ->collection('cover_image')->acceptedFileTypes(self::IMAGE)->maxSize(Uploads::kb(10240))->live()
                ->imageEditor()->imageEditorAspectRatioOptions(['3:4'])
                ->visible($is('image')),

            Slider::make('cover_focus')->label(self::t('cover_focus'))->helperText(self::t('cover_focus_help'))
                ->range(0, 100)->step(5)->default(50)->live(onBlur: true)
                ->visible($is('video_crop', 'image')),

            Grid::make(2)->visible(fn (Get $get) => $is('brand_logo')($get) || $get('type') === 'branding')->schema([
                SpatieMediaLibraryFileUpload::make('client_logo')->label(self::t('client_logo'))->helperText(self::t('client_logo_help'))
                    ->collection('client_logo')->acceptedFileTypes(['image/png', 'image/svg+xml', 'image/webp'])->maxSize(Uploads::kb(4096))->live()
                    ->required(fn (Get $get) => $is('brand_logo')($get)),
                ColorPicker::make('brand_color')->label(self::t('brand_color'))->live(onBlur: true)
                    ->required(fn (Get $get) => $is('brand_logo')($get)),
            ]),
        ];
    }

    private static function linksTab(): array
    {
        return [
            TextInput::make('website_url')->label(self::t('website_url'))->url()->live(onBlur: true)
                ->helperText(fn (Get $get) => $get('type') === 'website' ? self::t('website_url_required') : null)
                ->required(fn (Get $get) => $get('type') === 'website'),
            Grid::make(2)->visible(fn (Get $get) => $get('type') === 'app')->schema([
                TextInput::make('app_store_url')->label(self::t('app_store_url'))->url(),
                TextInput::make('play_store_url')->label(self::t('play_store_url'))->url(),
            ]),
        ];
    }

    /** A file of one list item, kept in a media collection with the item's uid and the field name. */
    private static function itemFile(string $field, string $label, array $types, int $maxKb, bool $required = true, string $collection = 'media'): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($field)
            ->label($label)
            ->collection($collection)
            ->customProperties(fn (Get $get) => ['item' => $get('uid'), 'field' => $field])
            ->filterMediaUsing(fn (Collection $media, Get $get) => $media->filter(
                fn (Media $m) => $m->getCustomProperty('item') === $get('uid') && $m->getCustomProperty('field', 'file') === $field
            ))
            ->acceptedFileTypes($types)
            ->maxSize(Uploads::kb($maxKb))
            ->required($required);
    }

    private static function uid(): Hidden
    {
        return Hidden::make('uid')->default(fn () => (string) Str::uuid());
    }

    /** A text in both languages, side by side. English is required only when the work has an English title. */
    private static function pair(string $field, string $label, bool $required = false): Grid
    {
        return Grid::make(2)->schema([
            TextInput::make("{$field}.ar")->label($label.' ('.__('admin.lang.ar').')')->required($required)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make("{$field}.en")->label($label.' ('.__('admin.lang.en').')')->extraInputAttributes(['dir' => 'ltr'])
                ->required(fn (Get $get) => $required && filled($get('title.en', isAbsolute: true))),
        ]);
    }

    private static function blockLabel(string $type): \Closure
    {
        return fn (?array $state) => self::t('items.'.$type).(($c = $state['caption']['ar'] ?? $state['title']['ar'] ?? $state['url'] ?? null) ? ' · '.Str::limit($c, 50) : '');
    }

    /** The media list (spec 4.4): any number of images, videos, embeds, PDFs and website shots, ordered by dragging. */
    private static function mediaList(): Builder
    {
        return Builder::make('media_items')->hiddenLabel()
            ->blocks([
                Block::make('image')->label(self::blockLabel('image'))->icon(Heroicon::OutlinedPhoto)->schema([
                    self::uid(),
                    self::itemFile('file', self::t('items.image'), self::IMAGE, 10240)->imageEditor(),
                    self::pair('alt', self::t('alt'), required: true),
                    self::pair('caption', self::t('caption')),
                ]),
                Block::make('video')->label(self::blockLabel('video'))->icon(Heroicon::OutlinedFilm)->schema([
                    self::uid(),
                    Grid::make(2)->schema([
                        self::itemFile('file', self::t('items.video'), self::VIDEO, 51200),
                        self::itemFile('poster', self::t('cover_poster'), self::IMAGE, 10240),
                    ]),
                    self::pair('caption', self::t('caption')),
                ]),
                Block::make('embed')->label(self::blockLabel('embed'))->icon(Heroicon::OutlinedPlayCircle)->schema([
                    self::uid(),
                    TextInput::make('url')->label(self::t('embed_url'))->helperText(self::t('embed_url_help'))->url()->required()
                        ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                            if (! Project::embed((string) $value)) {
                                $fail(self::t('embed_invalid'));
                            }
                        }),
                    self::pair('caption', self::t('caption')),
                ]),
                Block::make('pdf')->label(self::blockLabel('pdf'))->icon(Heroicon::OutlinedDocument)->schema([
                    self::uid(),
                    Grid::make(2)->schema([
                        self::itemFile('file', self::t('items.pdf'), ['application/pdf'], 20480),
                        self::itemFile('cover', self::t('pdf_cover'), self::IMAGE, 10240, required: false),
                    ]),
                    self::pair('title', self::t('pdf_title')),
                ]),
                Block::make('website')->label(self::blockLabel('website'))->icon(Heroicon::OutlinedComputerDesktop)->schema([
                    self::uid(),
                    Grid::make(2)->schema([
                        self::itemFile('file', self::t('website_desktop'), self::IMAGE, 10240),
                        self::itemFile('mobile', self::t('website_mobile'), self::IMAGE, 10240, required: false),
                    ]),
                    self::pair('caption', self::t('caption')),
                ]),
            ])
            ->blockPickerColumns(['default' => 1, 'sm' => 2])
            ->blockNumbers(false)
            ->reorderableWithDragAndDrop()
            ->collapsible()
            ->cloneable(false)
            ->addActionLabel(self::t('add_media'))
            ->live();
    }

    /** Optional blocks for the detail page only (spec 4.7). */
    private static function extraBlocks(): Builder
    {
        return Builder::make('extra_blocks')->hiddenLabel()
            ->blocks([
                Block::make('kpis')->label(self::t('blocks.kpis'))->icon(Heroicon::OutlinedChartBar)->schema([
                    Repeater::make('items')->hiddenLabel()->schema([
                        TextInput::make('prefix')->label(__('admin.home.prefix'))->maxLength(3),
                        TextInput::make('value')->label(__('admin.home.value'))->numeric()->required(),
                        TextInput::make('suffix')->label(__('admin.home.suffix'))->maxLength(3),
                        TextInput::make('label.ar')->label(__('admin.home.label').' ('.__('admin.lang.ar').')')->required(),
                        TextInput::make('label.en')->label(__('admin.home.label').' ('.__('admin.lang.en').')'),
                    ])->columns(5)->maxItems(4)->reorderableWithDragAndDrop()->defaultItems(1),
                ]),
                Block::make('palette')->label(self::t('blocks.palette'))->icon(Heroicon::OutlinedSwatch)->schema([
                    Repeater::make('colors')->label(self::t('colors'))->simple(ColorPicker::make('hex')->required())->grid(4)->defaultItems(1),
                    Repeater::make('fonts')->label(self::t('fonts'))->schema([
                        TextInput::make('name')->label(self::t('font_name'))->required(),
                        TextInput::make('sample')->label(self::t('font_sample')),
                    ])->columns(2)->defaultItems(0),
                ]),
                Block::make('before_after')->label(self::t('blocks.before_after'))->icon(Heroicon::OutlinedArrowsRightLeft)->schema([
                    self::uid(),
                    Grid::make(2)->schema([
                        self::itemFile('before', self::t('before'), self::IMAGE, 10240, collection: 'blocks'),
                        self::itemFile('after', self::t('after'), self::IMAGE, 10240, collection: 'blocks'),
                    ]),
                    self::pair('title', self::t('block_title')),
                ]),
                Block::make('quote')->label(self::t('blocks.quote'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->schema([
                    Select::make('testimonial_id')->label(self::t('quote_testimonial'))->helperText(self::t('quote_help'))
                        ->options(fn () => Testimonial::query()->ordered()->get()->mapWithKeys(fn ($t) => [$t->id => $t->client_name]))->live(),
                    Grid::make(2)->hidden(fn (Get $get) => filled($get('testimonial_id')))->schema([
                        Textarea::make('text.ar')->label(self::t('quote_text').' ('.__('admin.lang.ar').')')->rows(3),
                        Textarea::make('text.en')->label(self::t('quote_text').' ('.__('admin.lang.en').')')->rows(3),
                        TextInput::make('name')->label(self::t('quote_name')),
                        TextInput::make('role')->label(self::t('quote_role')),
                    ]),
                ]),
                Block::make('text')->label(self::t('blocks.text'))->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
                    self::pair('title', self::t('block_title')),
                    Grid::make(2)->schema([
                        RichEditor::make('body.ar')->label(self::t('block_body').' ('.__('admin.lang.ar').')')
                            ->toolbarButtons([['bold', 'italic', 'link'], ['h3'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                        RichEditor::make('body.en')->label(self::t('block_body').' ('.__('admin.lang.en').')')
                            ->toolbarButtons([['bold', 'italic', 'link'], ['h3'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                    ]),
                ]),
            ])
            ->blockNumbers(false)
            ->reorderableWithDragAndDrop()
            ->collapsible()
            ->cloneable(false)
            ->addActionLabel(self::t('add_block'));
    }

    /** What the live card preview needs, from the form as it is now (saved or just uploaded files). */
    private static function previewState(Get $get): array
    {
        $url = function ($state): ?string {
            foreach ((array) $state as $file) {
                if ($file instanceof TemporaryUploadedFile) {
                    try {
                        return $file->temporaryUrl();
                    } catch (\Throwable) {
                        return null;
                    }
                }
                if (is_string($file) && Str::isUuid($file) && ($m = Media::findByUuid($file))) {
                    return $m->disk !== 'public' || is_file($m->getPath()) ? Front::mediaSet($m, 800)['src'] : null;
                }
            }

            return null;
        };
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
        $items = collect($get('media_items') ?? []);
        $firstImage = $items->first(fn ($b) => ($b['type'] ?? null) === 'image');

        return [
            'title' => $get("title.{$locale}") ?: $get('title.ar'),
            'type' => $get('type'),
            'mode' => self::modeOf($get),
            'focus' => (int) ($get('cover_focus') ?? 50),
            'color' => $get('brand_color') ?: '#0B0340',
            'domain' => ($h = parse_url((string) $get('website_url'), PHP_URL_HOST)) ? preg_replace('/^www\./', '', $h) : null,
            'image' => $url($get('cover_image')) ?? ($firstImage ? $url($firstImage['data']['file'] ?? null) : null),
            'screenshot' => $url($get('cover_screenshot')),
            'video' => $url($get('cover_video')),
            'poster' => $url($get('cover_poster')),
            'logo' => $url($get('client_logo')),
            'counts' => $items->countBy(fn ($b) => ($b['type'] ?? '') === 'embed' ? 'video' : ($b['type'] ?? ''))->sortKeys()->all(),
        ];
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table->modifyQueryUsing(fn ($query) => $query->with(['services', 'media'])), [
            TextColumn::make('title')->label(self::t('title'))->searchable()->sortable()->weight('medium')
                ->description(fn (Project $r) => $r->client_name),
            TextColumn::make('type')->label(self::t('type'))->badge()->color('info')
                ->formatStateUsing(fn (string $state) => __('admin.projects.types.'.$state))->toggleable(),
            TextColumn::make('services.name')->label(self::t('services'))->badge()->color('gray')
                ->state(fn (Project $r) => $r->services->map->name->all())->toggleable(),
            TextColumn::make('media_count')->label(self::t('media_count'))->badge()->color('gray')
                ->state(fn (Project $r) => count($r->media_items ?? []))->toggleable(),
            IconColumn::make('needs_review')->label(__('admin.common.needs_review'))->boolean()
                ->trueIcon(Heroicon::OutlinedExclamationTriangle)->trueColor('warning')->falseIcon(null)->toggleable(),
        ], static::tableOptions([
            'thumbColumn' => ImageColumn::make('thumb')->label(__('admin.common.image'))
                ->state(fn (Project $r) => $r->thumbUrl())->imageHeight(52)
                ->extraImgAttributes(['style' => 'aspect-ratio:3/4;object-fit:cover;border-radius:6px'])->toggleable(),
            'filters' => [
                SelectFilter::make('type')->label(self::t('type'))->options(self::types())->multiple(),
                SelectFilter::make('services')->label(self::t('services'))->relationship('services', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                TernaryFilter::make('needs_review')->label(__('admin.common.needs_review')),
            ],
        ]));
    }

    public static function exportColumns(): array
    {
        return [
            'title' => self::t('title'), 'slug' => __('admin.common.slug'), 'client_name' => self::t('client_name'),
            'type' => self::t('type'), 'services' => self::t('services'), 'year' => self::t('year'),
            'website_url' => self::t('website_url'), 'status' => __('admin.common.status'), 'published_at' => __('admin.common.published_at'),
            'is_active' => __('admin.common.is_active'), 'is_featured' => __('admin.common.is_featured'), 'translation' => __('admin.common.translation'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
            'history' => ProjectHistory::route('/{record}/history'),
        ];
    }
}
