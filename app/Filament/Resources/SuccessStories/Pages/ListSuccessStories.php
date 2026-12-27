<?php

namespace App\Filament\Resources\SuccessStories\Pages;

use App\Filament\Resources\SuccessStories\SuccessStoryResource;
use App\Filament\Support\Pages\ContentList;

class ListSuccessStories extends ContentList
{
    protected static string $resource = SuccessStoryResource::class;
}
