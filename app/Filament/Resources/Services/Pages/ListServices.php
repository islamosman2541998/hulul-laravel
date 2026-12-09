<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Support\Pages\ContentList;

class ListServices extends ContentList
{
    protected static string $resource = ServiceResource::class;
}
