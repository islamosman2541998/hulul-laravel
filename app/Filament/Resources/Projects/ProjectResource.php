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
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Works (spec 4). Cover modes, the media list and the viewer are completed in phase 4. */
class ProjectResource extends ContentResource
{
    protected static ?string $model = Project::class;

    protected static string $langKey = 'projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = Project::query()->where('needs_review', true)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('admin.common.needs_review');
    }

    private static function types(): array
    {
        return collect(Project::TYPES)->mapWithKeys(fn ($t) => [$t => __('admin.projects.types.'.$t)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('title', $l, __('admin.projects.title')),
                    TextInput::make("client_name.{$l}")->label(__('admin.projects.client_name'))->maxLength(120),
                    Textarea::make("summary.{$l}")->label(__('admin.projects.summary'))->rows(3),
                ], ['title']),
            ]),
            Section::make(__('admin.common.media'))->description(__('admin.projects.media_help'))->schema([
                SpatieMediaLibraryFileUpload::make('cover_image')->label(__('admin.projects.cover_image'))->collection('cover_image')
                    ->image()->imageEditor()->imageEditorAspectRatioOptions(['3:4'])->maxSize(10240),
                SpatieMediaLibraryFileUpload::make('cover_video')->label(__('admin.projects.cover_video'))->collection('cover_video')
                    ->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(51200),
                SpatieMediaLibraryFileUpload::make('cover_poster')->label(__('admin.projects.cover_poster'))->collection('cover_poster')
                    ->image()->maxSize(10240),
                SpatieMediaLibraryFileUpload::make('media')->label(__('admin.projects.media'))->collection('media')
                    ->multiple()->reorderable()->maxSize(51200)
                    ->acceptedFileTypes(['image/*', 'video/mp4', 'application/pdf']),
            ]),
            ContentForm::seo(),
        ], [
            ContentForm::publishing(extra: [
                Toggle::make('needs_review')->label(__('admin.common.needs_review'))->helperText(__('admin.common.needs_review_help')),
            ]),
            Section::make(__('admin.common.basics'))->schema([
                ContentForm::slug('projects'),
                Select::make('type')->label(__('admin.projects.type'))->options(self::types())->required()->native(false)->live(),
                Select::make('services')->label(__('admin.projects.services'))->relationship('services', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                TextInput::make('year')->label(__('admin.projects.year'))->numeric()->minValue(2000)->maxValue(2100),
                TextInput::make('website_url')->label(__('admin.projects.website_url'))->url()
                    ->required(fn (Get $get) => $get('type') === 'website'),
                TextInput::make('app_store_url')->label(__('admin.projects.app_store_url'))->url()->visible(fn (Get $get) => $get('type') === 'app'),
                TextInput::make('play_store_url')->label(__('admin.projects.play_store_url'))->url()->visible(fn (Get $get) => $get('type') === 'app'),
                ColorPicker::make('brand_color')->label(__('admin.projects.brand_color'))->visible(fn (Get $get) => $get('type') === 'branding'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table->modifyQueryUsing(fn ($query) => $query->with('services')), [
            TextColumn::make('title')->label(__('admin.projects.title'))->searchable()->sortable()->weight('medium')
                ->description(fn (Project $r) => $r->client_name),
            TextColumn::make('type')->label(__('admin.projects.type'))->badge()->color('info')
                ->formatStateUsing(fn (string $state) => __('admin.projects.types.'.$state))->toggleable(),
            TextColumn::make('services.name')->label(__('admin.projects.services'))->badge()->color('gray')
                ->state(fn (Project $r) => $r->services->map->name->all())->toggleable(),
            IconColumn::make('needs_review')->label(__('admin.common.needs_review'))->boolean()
                ->trueIcon(Heroicon::OutlinedExclamationTriangle)->trueColor('warning')->falseIcon(null)->toggleable(),
        ], static::tableOptions([
            'thumb' => 'cover_image',
            'filters' => [
                SelectFilter::make('type')->label(__('admin.projects.type'))->options(self::types())->multiple(),
                SelectFilter::make('services')->label(__('admin.projects.services'))->relationship('services', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->multiple()->preload(),
                TernaryFilter::make('needs_review')->label(__('admin.common.needs_review')),
            ],
        ]));
    }

    public static function exportColumns(): array
    {
        return [
            'title' => __('admin.projects.title'), 'slug' => __('admin.common.slug'), 'client_name' => __('admin.projects.client_name'),
            'type' => __('admin.projects.type'), 'services' => __('admin.projects.services'), 'year' => __('admin.projects.year'),
            'website_url' => __('admin.projects.website_url'), 'status' => __('admin.common.status'), 'published_at' => __('admin.common.published_at'),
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
