<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Support\Pages\ContentCreate;

class CreateFaq extends ContentCreate
{
    protected static string $resource = FaqResource::class;
}
