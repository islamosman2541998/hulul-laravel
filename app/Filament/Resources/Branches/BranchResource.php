<?php

namespace App\Filament\Resources\Branches;

use App\Filament\Resources\Branches\Pages\BranchHistory;
use App\Filament\Resources\Branches\Pages\CreateBranch;
use App\Filament\Resources\Branches\Pages\EditBranch;
use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Branch;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Branches: contacts in the header menu, footer, contact page and WhatsApp chooser (LocalBusiness schema in phase 6). */
class BranchResource extends ContentResource
{
    protected static ?string $model = Branch::class;

    protected static string $langKey = 'branches';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('name', $l, __('admin.branches.name'), slug: false, max: 80),
                    TextInput::make("address.{$l}")->label(__('admin.branches.address'))->maxLength(200),
                    Textarea::make("opening_hours.{$l}")->label(__('admin.branches.opening_hours'))->rows(2),
                ], ['name']),
            ]),
            Section::make(__('admin.common.basics'))->schema([
                Repeater::make('phones')->label(__('admin.branches.phones'))
                    ->simple(TextInput::make('phone')->label(__('admin.branches.phone'))->tel()->required())
                    ->reorderableWithDragAndDrop()->defaultItems(1),
                TextInput::make('email')->label(__('admin.branches.email'))->email(),
                TextInput::make('whatsapp')->label(__('admin.branches.whatsapp'))->helperText(__('admin.branches.whatsapp_help'))->regex('/^\+?[0-9 ]{8,20}$/'),
                TextInput::make('map_url')->label(__('admin.branches.map_url'))->url(),
            ]),
        ], [
            ContentForm::publishing(status: false, featured: false),
            Section::make(__('admin.branches.key'))->schema([
                TextInput::make('key')->label(__('admin.branches.key'))->required()->alphaDash()->maxLength(20)->unique('branches', 'key', ignoreRecord: true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table, [
            TextColumn::make('name')->label(__('admin.branches.name'))->searchable()->weight('medium')->description(fn (Branch $r) => $r->address),
            TextColumn::make('phones')->label(__('admin.branches.phones'))->badge()->color('gray')->toggleable(),
            TextColumn::make('email')->label(__('admin.branches.email'))->toggleable(),
        ], static::tableOptions(['status' => false, 'featured' => false]));
    }

    public static function exportColumns(): array
    {
        return ['name' => __('admin.branches.name'), 'address' => __('admin.branches.address'), 'phones' => __('admin.branches.phones'),
            'email' => __('admin.branches.email'), 'whatsapp' => __('admin.branches.whatsapp'), 'is_active' => __('admin.common.is_active')];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBranches::route('/'),
            'create' => CreateBranch::route('/create'),
            'edit' => EditBranch::route('/{record}/edit'),
            'history' => BranchHistory::route('/{record}/history'),
        ];
    }
}
