<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\Pages\ContentList;

class ListPosts extends ContentList
{
    protected static string $resource = PostResource::class;
}
