<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\Pages\ContentEdit;

class EditPage extends ContentEdit
{
    protected static string $resource = PageResource::class;
}
