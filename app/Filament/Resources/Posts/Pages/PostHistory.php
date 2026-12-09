<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\HistoryPage;

class PostHistory extends HistoryPage
{
    protected static string $resource = PostResource::class;
}
