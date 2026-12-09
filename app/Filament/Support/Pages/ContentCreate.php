<?php

namespace App\Filament\Support\Pages;

use App\Filament\Resources\Concerns\HasTranslatableForm;
use Filament\Resources\Pages\CreateRecord;

abstract class ContentCreate extends CreateRecord
{
    use HasTranslatableForm;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
