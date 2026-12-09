<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\Pages\ContentCreate;

class CreatePost extends ContentCreate
{
    protected static string $resource = PostResource::class;
}
