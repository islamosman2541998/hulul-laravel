<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\Pages\ContentList;

class ListCategories extends ContentList
{
    protected static string $resource = CategoryResource::class;
}
