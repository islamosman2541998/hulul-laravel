<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Services\Pages\ServiceHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Service;
use App\Support\Front;
use App\Support\Uploads;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ServiceResource extends ContentResource
{
    protected static ?string $model = Service::class;

    protected static string $langKey = 'services';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('name', $l, __('admin.services.name')),
                    Textarea::make("short.{$l}")->label(__('admin.services.short'))->rows(2)->maxLength(300),
                    Textarea::make("intro.{$l}")->label(__('admin.services.intro'))->rows(3),
                    Repeater::make("items.{$l}")->label(__('admin.services.items'))
                        ->simple(TextInput::make('item')->label(__('admin.services.item'))->required())
                        ->reorderableWithDragAndDrop()->collapsible()->defaultItems(0),
                    TextInput::make("cta.{$l}")->label(__('admin.services.cta'))->maxLength(80),
                    Repeater::make("method.{$l}")->label(__('admin.services.method'))
                        ->schema([
                            TextInput::make('t')->label(__('admin.services.method_t'))->required(),
                            Textarea::make('d')->label(__('admin.services.method_d'))->rows(2),
                        ])
                        ->itemLabel(fn (array $state) => $state['t'] ?? null)
                        ->collapsed()->reorderableWithDragAndDrop()->defaultItems(0),
                    RichEditor::make("body.{$l}")->label(__('admin.services.body'))->helperText(__('admin.services.body_help'))
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                ], ['name', 'short']),
            ]),
            ContentForm::seo('name', 'intro'),
        ], [
            ContentForm::publishing(),
            Section::make(__('admin.common.basics'))->schema([
                ContentForm::slug('services'),
            ]),
            Section::make(__('admin.common.media'))->schema([
                SpatieMediaLibraryFileUpload::make('mascot')->label(__('admin.services.mascot'))->collection('mascot')
                    ->image()->maxSize(Uploads::kb(4096))->imagePreviewHeight('120')
                    ->getUploadedFileUsing(fn (SpatieMediaLibraryFileUpload $component, string $file): ?array => self::mediaPreview($component, $file)),
                SpatieMediaLibraryFileUpload::make('cover')->label(__('admin.services.cover'))->collection('cover')
                    ->helperText(__('admin.services.cover_help'))
                    ->image()->imageEditor()->imageEditorAspectRatios(['5:4'])->maxSize(Uploads::kb(10240))
                    ->getUploadedFileUsing(fn (SpatieMediaLibraryFileUpload $component, string $file): ?array => self::mediaPreview($component, $file)),
                SpatieMediaLibraryFileUpload::make('hero')->label(__('admin.services.hero'))->collection('hero')
                    ->image()->imageEditor()->maxSize(Uploads::kb(10240))
                    ->getUploadedFileUsing(fn (SpatieMediaLibraryFileUpload $component, string $file): ?array => self::mediaPreview($component, $file)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table->modifyQueryUsing(fn ($query) => $query->withCount('projects')), [
            TextColumn::make('name')->label(__('admin.services.name'))->searchable()->sortable()->weight('medium')
                ->description(fn (Service $r) => $r->slug),
            TextColumn::make('projects_count')->label(__('admin.services.projects'))->badge()->color('gray')->toggleable(),
        ], static::tableOptions([
            'thumbColumn' => ImageColumn::make('mascot_preview')->label(__('admin.common.image'))
                ->state(fn (Service $record): string => Front::mascotUrl($record))
                ->imageHeight(44)->square()->toggleable(),
        ]));
    }

    private static function mediaPreview(SpatieMediaLibraryFileUpload $component, string $file): ?array
    {
        $record = $component->getRecord();

        if (! $record instanceof Service) {
            return null;
        }

        $media = $record->getMedia($component->getCollection() ?? 'default')
            ->first(fn (Media $item): bool => strcasecmp($item->uuid, $file) === 0);

        if (! $media) {
            return null;
        }

        if ($component->getCollection() === 'mascot') {
            $url = Front::mascotUrl($record);
        } elseif (is_file($media->getPath())) {
            $url = $media->getUrl();
        } elseif ($pexelsId = $media->getCustomProperty('pexels_id')) {
            $url = Front::px($pexelsId, 1920);
        } else {
            return null;
        }

        return [
            'name' => $media->name ?? $media->file_name,
            'size' => $media->size,
            'type' => $media->mime_type,
            'url' => Str::sanitizeUrl($url),
        ];
    }

    public static function exportColumns(): array
    {
        return [
            'name' => __('admin.services.name'), 'slug' => __('admin.common.slug'), 'short' => __('admin.services.short'),
            'intro' => __('admin.services.intro'), 'items' => __('admin.services.items'), 'status' => __('admin.common.status'),
            'is_active' => __('admin.common.is_active'), 'is_featured' => __('admin.common.is_featured'), 'translation' => __('admin.common.translation'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
            'history' => ServiceHistory::route('/{record}/history'),
        ];
    }
}
