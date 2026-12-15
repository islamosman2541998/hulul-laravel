<?php

namespace App\Filament\Resources\JobApplications\Pages;

use App\Filament\Actions\ExcelExport;
use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Models\JobApplication;
use Filament\Resources\Pages\ListRecords;

class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExcelExport::all(JobApplicationResource::exportColumns(), 'job-applications', fn () => JobApplication::query()),
        ];
    }
}
