<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Support\DailyCounts;
use App\Models\JobApplication;
use App\Models\Vacancy;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Hiring at a glance. Shown to users who can open job applications (HR, Super Admin). */
class JobStats extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', JobApplication::class) ?? false;
    }

    public function getHeading(): string
    {
        return __('admin.dashboard.jobs');
    }

    protected function getStats(): array
    {
        $daily = DailyCounts::lastDays(JobApplication::query(), 7);
        $waiting = JobApplication::query()->where('status', 'new')->count();
        $open = Vacancy::query()->open()->where('is_active', true)->published()->count();

        return [
            Stat::make(__('admin.dashboard.new_applications'), $waiting)
                ->description($waiting ? __('admin.dashboard.needs_reply') : __('admin.dashboard.all_caught_up'))
                ->descriptionIcon($waiting ? Heroicon::OutlinedInboxArrowDown : Heroicon::OutlinedCheckCircle)
                ->color($waiting ? 'warning' : 'success')
                ->url(JobApplicationResource::getUrl('index', ['filters' => ['status' => ['value' => 'new']]])),
            Stat::make(__('admin.dashboard.applications_week'), $daily->sum())
                ->chart($daily->all())
                ->url(JobApplicationResource::getUrl()),
            Stat::make(__('admin.dashboard.open_vacancies'), $open)
                ->description(__('admin.dashboard.of_total', ['total' => Vacancy::query()->count()]))->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->url(auth()->user()?->can('viewAny', Vacancy::class) ? VacancyResource::getUrl() : null),
        ];
    }
}
