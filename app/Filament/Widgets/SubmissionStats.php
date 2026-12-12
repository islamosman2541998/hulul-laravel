<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SubmissionStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'editor']) ?? false;
    }

    protected function getStats(): array
    {
        $url = FormSubmissionResource::getUrl();

        return [
            Stat::make(__('submissions.today'), FormSubmission::query()->whereDate('created_at', today())->count())->url($url),
            Stat::make(__('submissions.week'), FormSubmission::query()->where('created_at', '>=', now()->subDays(7))->count())->url($url),
            Stat::make(__('submissions.unread'), FormSubmission::query()->where('status', 'new')->count())->url($url),
        ];
    }
}
