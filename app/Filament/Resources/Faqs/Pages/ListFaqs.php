<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Support\Pages\ContentList;

class ListFaqs extends ContentList
{
    protected static string $resource = FaqResource::class;
}
