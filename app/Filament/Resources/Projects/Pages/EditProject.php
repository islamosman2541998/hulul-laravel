<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\Pages\ContentEdit;

class EditProject extends ContentEdit
{
    use ProjectFormHooks;

    protected static string $resource = ProjectResource::class;
}
