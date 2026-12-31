<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Filament\Support\DailyCounts;
use App\Models\FormSubmission;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Messages today and this week (with the last 7 days), and the ones still waiting. */
class SubmissionStats extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): string
    {
        return __('admin.dashboard.messages');
    }

    protected function getStats(): array
    {
        $url = FormSubmissionResource::getUrl();
        $daily = DailyCounts::lastDays(FormSubmission::query(), 7);
        $waiting = FormSubmission::query()->where('status', 'new')->count();

        return [
            Stat::make(__('submissions.today'), $daily->last())
                ->chart($daily->all())->color('primary')
                ->url($url),
            Stat::make(__('submissions.week'), $daily->sum())
                ->chart($daily->all())
                ->url($url),
            Stat::make(__('submissions.unread'), $waiting)
                ->description($waiting ? __('admin.dashboard.needs_reply') : __('admin.dashboard.all_caught_up'))
                ->descriptionIcon($waiting ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedCheckCircle)
                ->color($waiting ? 'warning' : 'success')
                ->url(FormSubmissionResource::getUrl('index', ['filters' => ['status' => ['value' => 'new']]])),
        ];
    }
}
