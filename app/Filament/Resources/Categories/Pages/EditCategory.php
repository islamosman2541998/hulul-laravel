<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\Pages\ContentEdit;

class EditCategory extends ContentEdit
{
    protected static string $resource = CategoryResource::class;
}
