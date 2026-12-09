<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\Pages\ContentCreate;

class CreateCategory extends ContentCreate
{
    protected static string $resource = CategoryResource::class;
}
