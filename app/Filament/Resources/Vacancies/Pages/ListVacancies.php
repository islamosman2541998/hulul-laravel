<?php

namespace App\Filament\Resources\Vacancies\Pages;

use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Support\Pages\ContentList;

class ListVacancies extends ContentList
{
    protected static string $resource = VacancyResource::class;
}
