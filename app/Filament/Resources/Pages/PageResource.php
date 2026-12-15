<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Pages\PageHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Page;
use App\Support\Uploads;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The fixed pages of the site: their texts, hero image and SEO. They cannot be added or deleted. */
class PageResource extends ContentResource
{
    protected static ?string $model = Page::class;

    protected static string $langKey = 'pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.content');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    private static function is(Get $get, string ...$keys): bool
    {
        return in_array($get('key'), $keys, true);
    }

    public static function form(Schema $schema): Schema
    {
        $a = fn (string $k) => __('admin.pages.about.'.$k);
        $n = fn (string $k) => __('admin.pages.innov.'.$k);
        $j = fn (string $k) => __('admin.pages.jobs.'.$k);

        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('title', $l, __('admin.pages.title'), slug: false),
                    TextInput::make("sections.{$l}.heading")->label(__('admin.pages.heading'))
                        ->visible(fn (Get $get) => self::is($get, 'services', 'work', 'blog', 'contact', 'start', 'jobs')),
                    Textarea::make("intro.{$l}")->label(__('admin.pages.intro'))->rows(3)
                        ->visible(fn (Get $get) => ! self::is($get, 'privacy', 'terms')),
                    RichEditor::make("body.{$l}")->label(__('admin.pages.body'))
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                        ->visible(fn (Get $get) => self::is($get, 'privacy', 'terms')),

                    // about page
                    Fieldset::make($a('lead'))->columns(1)->visible(fn (Get $get) => self::is($get, 'about'))->schema([
                        Textarea::make("sections.{$l}.lead")->label($a('lead'))->rows(2),
                        Textarea::make("sections.{$l}.p1")->label($a('p1'))->rows(3),
                        Textarea::make("sections.{$l}.p2")->label($a('p2'))->rows(3),
                        TextInput::make("sections.{$l}.cta")->label($a('cta')),
                    ]),
                    Fieldset::make($a('story_title'))->columns(1)->visible(fn (Get $get) => self::is($get, 'about'))->schema([
                        TextInput::make("sections.{$l}.story_eyebrow")->label($a('story_eyebrow')),
                        TextInput::make("sections.{$l}.story_title")->label($a('story_title')),
                        TextInput::make("sections.{$l}.story_label")->label($a('story_label')),
                        TextInput::make("sections.{$l}.mission")->label($a('mission')),
                        Textarea::make("sections.{$l}.mission_text")->label($a('mission_text'))->rows(2),
                        TextInput::make("sections.{$l}.vision")->label($a('vision')),
                        Textarea::make("sections.{$l}.vision_text")->label($a('vision_text'))->rows(2),
                    ]),
                    Fieldset::make($a('why_title'))->columns(1)->visible(fn (Get $get) => self::is($get, 'about'))->schema([
                        TextInput::make("sections.{$l}.why_title")->label($a('why_title')),
                        Repeater::make("sections.{$l}.why")->label($a('why'))
                            ->schema([TextInput::make('t')->label($a('why_t'))->required(), Textarea::make('d')->label($a('why_d'))->rows(2)])
                            ->itemLabel(fn (array $state) => $state['t'] ?? null)->collapsed()->reorderableWithDragAndDrop()->maxItems(6),
                    ]),

                    // careers page
                    Fieldset::make(__('admin.pages.keys.jobs'))->columns(1)->visible(fn (Get $get) => self::is($get, 'jobs'))->schema([
                        TextInput::make("sections.{$l}.list_title")->label($j('list_title')),
                        Textarea::make("sections.{$l}.empty")->label($j('empty'))->rows(2),
                        TextInput::make("sections.{$l}.why_title")->label($j('why_title')),
                        Repeater::make("sections.{$l}.why")->label($j('why'))
                            ->schema([TextInput::make('t')->label($a('why_t'))->required(), Textarea::make('d')->label($a('why_d'))->rows(2)])
                            ->itemLabel(fn (array $state) => $state['t'] ?? null)->collapsed()->reorderableWithDragAndDrop()->maxItems(6),
                        TextInput::make("sections.{$l}.apply_title")->label($j('apply_title')),
                        Textarea::make("sections.{$l}.apply_text")->label($j('apply_text'))->rows(2),
                    ]),

                    // services page: the innovation section
                    Fieldset::make($n('title'))->columns(1)->visible(fn (Get $get) => self::is($get, 'services'))->schema([
                        Repeater::make("sections.{$l}.innov.parts")->label($n('parts'))
                            ->simple(TextInput::make('part')->label($n('part'))->required())->minItems(3)->maxItems(3)->reorderable(false),
                        Textarea::make("sections.{$l}.innov.lead")->label($n('lead'))->rows(3),
                        Repeater::make("sections.{$l}.innov.pillars")->label($n('pillars'))
                            ->schema([TextInput::make('t')->label($n('pillar_t'))->required(), TextInput::make('d')->label($n('pillar_d'))])
                            ->itemLabel(fn (array $state) => $state['t'] ?? null)->collapsed()->reorderableWithDragAndDrop(),
                        TextInput::make("sections.{$l}.innov.cta")->label($n('cta')),
                    ]),
                ], ['title']),
            ]),
            ContentForm::seo('title', 'intro'),
        ], [
            ContentForm::publishing(featured: false),
            Section::make(__('admin.common.media'))->schema([
                SpatieMediaLibraryFileUpload::make('hero')->label(__('admin.pages.hero'))->collection('hero')->image()->imageEditor()->maxSize(Uploads::kb(10240)),
            ])->visible(fn (Get $get) => ! self::is($get, 'privacy', 'terms')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table, [
            TextColumn::make('key')->label(__('admin.pages.key'))->formatStateUsing(fn (string $state) => __('admin.pages.keys.'.$state))->weight('medium')
                ->description(fn (Page $r) => $r->title),
        ], static::tableOptions(['featured' => false, 'export' => []]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'edit' => EditPage::route('/{record}/edit'),
            'history' => PageHistory::route('/{record}/history'),
        ];
    }
}
