<?php

namespace App\Filament\Support\Pages;

use App\Filament\Resources\Concerns\HasTranslatableForm;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

abstract class ContentEdit extends EditRecord
{
    use HasTranslatableForm;

    protected function getHeaderActions(): array
    {
        $resource = static::getResource();

        return array_values(array_filter([
            $resource::hasPreview() ? Action::make('preview')->label(__('admin.common.preview'))->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => $resource::previewUrl($this->getRecord()))->openUrlInNewTab() : null,
            $resource::hasPage('history') ? Action::make('history')->label(__('admin.common.history'))->icon(Heroicon::OutlinedClock)->color('gray')
                ->url(fn () => $resource::historyUrl($this->getRecord())) : null,
            ActionGroup::make(array_values(array_filter([
                $resource::canDelete($this->getRecord()) ? DeleteAction::make() : null,
                RestoreAction::make(),
                ForceDeleteAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin')),
            ]))),
        ]));
    }
}
