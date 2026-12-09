<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\Pages\ContentEdit;

class EditPost extends ContentEdit
{
    protected static string $resource = PostResource::class;
}
