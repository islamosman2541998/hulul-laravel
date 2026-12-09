<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\Pages\ContentList;

class ListProjects extends ContentList
{
    protected static string $resource = ProjectResource::class;
}
