<?php

namespace App\Filament\Support\Pages;

use App\Filament\Actions\ExcelExport;
use App\Filament\Resources\Concerns\HasUndoDelete;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

abstract class ContentList extends ListRecords
{
    use HasUndoDelete;

    protected function getHeaderActions(): array
    {
        $resource = static::getResource();

        return array_values(array_filter([
            $resource::exportColumns() ? ExcelExport::all($resource::exportColumns(), str($resource::getPluralModelLabel())->slug()->toString() ?: 'export', fn () => $resource::getEloquentQuery()) : null,
            $resource::hasPage('create') ? CreateAction::make() : null,
        ]));
    }
}
