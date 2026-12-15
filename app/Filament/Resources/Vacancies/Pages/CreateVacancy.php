<?php

namespace App\Filament\Resources\Vacancies\Pages;

use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Support\Pages\ContentCreate;

class CreateVacancy extends ContentCreate
{
    protected static string $resource = VacancyResource::class;
}
