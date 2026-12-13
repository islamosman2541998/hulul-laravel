<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Resources\Testimonials\Pages\TestimonialHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Testimonial;
use App\Support\Uploads;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Entered by the Hulul team only; never written for a client (spec 3.2). */
class TestimonialResource extends ContentResource
{
    protected static ?string $model = Testimonial::class;

    protected static string $langKey = 'testimonials';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'client_name';

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('client_name', $l, __('admin.testimonials.client_name'), slug: false, max: 120),
                    TextInput::make("role.{$l}")->label(__('admin.testimonials.role'))->maxLength(120),
                    Textarea::make("quote.{$l}")->label(__('admin.testimonials.quote'))->helperText(__('admin.testimonials.quote_help'))->rows(4),
                    Repeater::make("work_tags.{$l}")->label(__('admin.testimonials.work_tags'))
                        ->simple(TextInput::make('tag')->label(__('admin.testimonials.tag'))->required())
                        ->reorderableWithDragAndDrop()->defaultItems(0),
                ], ['client_name', 'quote']),
            ]),
        ], [
            ContentForm::publishing(),
            Section::make(__('admin.common.media'))->schema([
                SpatieMediaLibraryFileUpload::make('logo')->label(__('admin.testimonials.logo'))->collection('logo')->image()->maxSize(Uploads::kb(4096)),
                Toggle::make('keep_color')->label(__('admin.testimonials.keep_color')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table, [
            TextColumn::make('client_name')->label(__('admin.testimonials.client_name'))->searchable(['client_name', 'quote'])->sortable()->weight('medium'),
            TextColumn::make('quote')->label(__('admin.testimonials.quote'))->limit(70)->placeholder('—')->toggleable(),
        ], static::tableOptions(['thumb' => 'logo']));
    }

    public static function exportColumns(): array
    {
        return ['client_name' => __('admin.testimonials.client_name'), 'role' => __('admin.testimonials.role'), 'quote' => __('admin.testimonials.quote'),
            'work_tags' => __('admin.testimonials.work_tags'), 'is_active' => __('admin.common.is_active'), 'translation' => __('admin.common.translation')];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTestimonials::route('/'),
            'create' => CreateTestimonial::route('/create'),
            'edit' => EditTestimonial::route('/{record}/edit'),
            'history' => TestimonialHistory::route('/{record}/history'),
        ];
    }
}
