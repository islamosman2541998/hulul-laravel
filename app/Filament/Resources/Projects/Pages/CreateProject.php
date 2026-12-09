<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\Pages\ContentCreate;

class CreateProject extends ContentCreate
{
    use ProjectFormHooks;

    protected static string $resource = ProjectResource::class;
}
