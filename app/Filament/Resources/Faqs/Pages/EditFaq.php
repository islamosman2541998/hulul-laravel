<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Support\Pages\ContentEdit;

class EditFaq extends ContentEdit
{
    protected static string $resource = FaqResource::class;
}
