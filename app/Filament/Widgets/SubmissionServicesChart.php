<?php

namespace App\Filament\Widgets;

use App\Models\FormSubmission;
use Filament\Widgets\ChartWidget;

class SubmissionServicesChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'editor']) ?? false;
    }

    public function getHeading(): string
    {
        return __('submissions.services_chart');
    }

    protected function getData(): array
    {
        $counts = FormSubmission::query()->where('created_at', '>=', now()->subDays(30))
            ->pluck('services')->flatMap(fn ($services) => is_array($services) ? $services : json_decode($services ?? '[]', true))
            ->countBy()->sortDesc()->take(6);

        return [
            'labels' => $counts->keys()->all(),
            'datasets' => [['data' => $counts->values()->all()]],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
