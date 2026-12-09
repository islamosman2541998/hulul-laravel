<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\HistoryPage;

class CategoryHistory extends HistoryPage
{
    protected static string $resource = CategoryResource::class;
}
