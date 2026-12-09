<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\Pages\ContentList;

class ListPages extends ContentList
{
    protected static string $resource = PageResource::class;
}
