<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Support\Pages\ContentList;

class ListBranches extends ContentList
{
    protected static string $resource = BranchResource::class;
}
