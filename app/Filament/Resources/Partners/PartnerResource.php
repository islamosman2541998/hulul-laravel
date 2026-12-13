<?php

namespace App\Filament\Resources\Partners;

use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\Partners\Pages\PartnerHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Models\Partner;
use App\Support\Uploads;
use BackedEnum;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartnerResource extends ContentResource
{
    protected static ?string $model = Partner::class;

    protected static string $langKey = 'partners';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.basics'))->schema([
                TextInput::make('name')->label(__('admin.partners.name'))->required()->maxLength(120),
                TextInput::make('url')->label(__('admin.partners.url'))->url(),
                ToggleButtons::make('marquee_row')->label(__('admin.partners.marquee_row'))
                    ->options(__('admin.partners.rows'))->default('both')->inline()->required(),
            ]),
        ], [
            ContentForm::publishing(status: false),
            Section::make(__('admin.common.media'))->schema([
                SpatieMediaLibraryFileUpload::make('logo')->label(__('admin.partners.logo'))->collection('logo')->image()->maxSize(Uploads::kb(4096))->required(),
                Toggle::make('keep_color')->label(__('admin.partners.keep_color')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table, [
            TextColumn::make('name')->label(__('admin.partners.name'))->searchable()->sortable()->weight('medium')->description(fn (Partner $r) => $r->url),
            TextColumn::make('marquee_row')->label(__('admin.partners.marquee_row'))->formatStateUsing(fn ($state) => __('admin.partners.rows.'.$state))->badge()->color('gray')->toggleable(),
            ContentTable::toggle('keep_color', __('admin.partners.keep_color')),
        ], static::tableOptions(['thumb' => 'logo', 'status' => false, 'translated' => false]));
    }

    public static function exportColumns(): array
    {
        return ['name' => __('admin.partners.name'), 'url' => __('admin.partners.url'), 'marquee_row' => __('admin.partners.marquee_row'),
            'keep_color' => __('admin.partners.keep_color'), 'is_active' => __('admin.common.is_active'), 'is_featured' => __('admin.common.is_featured')];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'edit' => EditPartner::route('/{record}/edit'),
            'history' => PartnerHistory::route('/{record}/history'),
        ];
    }
}
