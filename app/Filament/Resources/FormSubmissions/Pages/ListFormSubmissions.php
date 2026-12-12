<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Actions\ExcelExport;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use Filament\Resources\Pages\ListRecords;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExcelExport::all(FormSubmissionResource::exportColumns(), 'submissions', fn () => FormSubmission::query()),
        ];
    }
}
