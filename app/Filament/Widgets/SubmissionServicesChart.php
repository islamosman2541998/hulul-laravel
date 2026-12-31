<?php

namespace App\Filament\Widgets;

use App\Models\FormSubmission;
use App\Models\Service;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class SubmissionServicesChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 3;

    protected ?string $heading = null;

    private const COLORS = ['#F2BF04', '#54E0C5', '#4A467F', '#FF8A65', '#8F8DB4', '#BDBCD6'];

    public function getHeading(): string
    {
        return __('submissions.services_chart');
    }

    protected function getData(): array
    {
        $counts = FormSubmission::query()->where('created_at', '>=', now()->subDays(30))
            ->pluck('services')->flatMap(fn ($services) => is_array($services) ? $services : json_decode($services ?? '[]', true))
            ->countBy()->sortDesc()->take(6);
        $names = Service::query()->whereIn('slug', $counts->keys())->get(['slug', 'name'])
            ->mapWithKeys(fn (Service $service) => [$service->slug => $service->name ?: $service->slug]);

        return [
            'labels' => $counts->keys()->map(fn ($slug) => $slug === 'other' ? __('admin.dashboard.other_service') : ($names[$slug] ?? $slug))->all(),
            'datasets' => [[
                'data' => $counts->values()->all(),
                'backgroundColor' => array_slice(self::COLORS, 0, $counts->count()),
                'borderWidth' => 0,
            ]],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'cutout' => '62%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
