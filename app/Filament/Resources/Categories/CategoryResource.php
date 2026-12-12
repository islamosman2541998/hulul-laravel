<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CategoryHistory;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Category;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoryResource extends ContentResource
{
    protected static ?string $model = Category::class;

    protected static string $langKey = 'categories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.blog');
    }

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('name', $l, __('admin.categories.name'), max: 80),
                    Textarea::make("description.{$l}")->label(__('admin.categories.description'))->rows(3),
                ], ['name']),
            ]),
            ContentForm::seo('name', 'description', marketingScripts: false),
        ], [
            ContentForm::publishing(featured: false),
            Section::make(__('admin.common.basics'))->schema([ContentForm::slug('categories')]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table->modifyQueryUsing(fn ($query) => $query->withCount('posts')), [
            TextColumn::make('name')->label(__('admin.categories.name'))->searchable()->sortable()->weight('medium')
                ->description(fn (Category $r) => $r->slug),
            TextColumn::make('posts_count')->label(__('admin.categories.posts'))->badge()->color('gray'),
        ], static::tableOptions(['featured' => false]));
    }

    public static function exportColumns(): array
    {
        return ['name' => __('admin.categories.name'), 'slug' => __('admin.common.slug'), 'description' => __('admin.categories.description'),
            'status' => __('admin.common.status'), 'is_active' => __('admin.common.is_active'), 'translation' => __('admin.common.translation')];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
            'history' => CategoryHistory::route('/{record}/history'),
        ];
    }
}
