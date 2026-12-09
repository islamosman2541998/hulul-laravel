<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Support\Pages\ContentCreate;

class CreateService extends ContentCreate
{
    protected static string $resource = ServiceResource::class;
}
