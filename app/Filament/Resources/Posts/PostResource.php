<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\Pages\PostHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Post;
use BackedEnum;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Articles. The full editor blocks, table of contents and RSS come in phase 5. */
class PostResource extends ContentResource
{
    protected static ?string $model = Post::class;

    protected static string $langKey = 'posts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.blog');
    }

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('title', $l, __('admin.posts.title'), max: 200),
                    Textarea::make("excerpt.{$l}")->label(__('admin.posts.excerpt'))->rows(3)->maxLength(400),
                    RichEditor::make("body.{$l}")->label(__('admin.posts.body'))
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'strike', 'link'],
                            ['h2', 'h3'],
                            ['alignStart', 'alignCenter', 'alignEnd'],
                            ['blockquote', 'bulletList', 'orderedList', 'table'],
                            ['attachFiles'],
                            ['undo', 'redo'],
                        ])
                        ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('posts/content')->fileAttachmentsVisibility('public')
                        ->extraInputAttributes(['style' => 'min-height: 22rem']),
                ], ['title', 'body']),
            ]),
            ContentForm::seo(),
        ], [
            ContentForm::publishing(),
            Section::make(__('admin.common.basics'))->schema([
                ContentForm::slug('posts'),
                Select::make('services')->label(__('admin.posts.services'))->relationship('services', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                Select::make('category_id')->label(__('admin.posts.category'))->relationship('category', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->preload()->native(false),
                Select::make('author_id')->label(__('admin.posts.author'))->relationship('author', 'name')
                    ->default(fn () => auth()->id())->native(false),
            ]),
            Section::make(__('admin.common.media'))->schema([
                SpatieMediaLibraryFileUpload::make('cover')->label(__('admin.posts.cover'))->collection('cover')
                    ->image()->imageEditor()->maxSize(10240),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table->modifyQueryUsing(fn ($query) => $query->with('services'))->defaultSort('published_at', 'desc'), [
            TextColumn::make('title')->label(__('admin.posts.title'))->searchable()->sortable()->weight('medium')->limit(60)
                ->description(fn (Post $r) => $r->slug),
            TextColumn::make('services.name')->label(__('admin.posts.services'))->badge()->color('gray')
                ->state(fn (Post $r) => $r->services->map->name->all())->toggleable(),
            TextColumn::make('published_at')->label(__('admin.common.published_at'))->date('Y-m-d')->sortable()->toggleable(),
            TextColumn::make('reading_minutes')->label(__('admin.posts.reading_minutes'))->suffix(' min')->toggleable(isToggledHiddenByDefault: true),
        ], static::tableOptions([
            'thumb' => 'cover',
            'reorder' => false,
            'filters' => [
                SelectFilter::make('services')->label(__('admin.posts.services'))->relationship('services', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                SelectFilter::make('category_id')->label(__('admin.posts.category'))->relationship('category', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name),
            ],
        ]));
    }

    public static function exportColumns(): array
    {
        return [
            'title' => __('admin.posts.title'), 'slug' => __('admin.common.slug'), 'excerpt' => __('admin.posts.excerpt'),
            'services' => __('admin.posts.services'), 'category' => __('admin.posts.category'), 'author' => __('admin.posts.author'),
            'status' => __('admin.common.status'), 'published_at' => __('admin.common.published_at'), 'reading_minutes' => __('admin.posts.reading_minutes'),
            'is_active' => __('admin.common.is_active'), 'is_featured' => __('admin.common.is_featured'), 'translation' => __('admin.common.translation'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
            'history' => PostHistory::route('/{record}/history'),
        ];
    }
}
