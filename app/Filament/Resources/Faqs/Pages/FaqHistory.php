<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Support\HistoryPage;

class FaqHistory extends HistoryPage
{
    protected static string $resource = FaqResource::class;
}
