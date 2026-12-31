<?php

namespace App\Filament\Widgets;

use App\Models\FormSubmission;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class SubmissionChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 2;

    protected ?string $heading = null;

    public function getHeading(): string
    {
        return __('submissions.chart');
    }

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn ($offset) => today()->subDays($offset));
        $counts = FormSubmission::query()->where('created_at', '>=', today()->subDays(6))
            ->get(['form', 'created_at'])->groupBy(fn (FormSubmission $submission) => $submission->created_at->format('Y-m-d'));
        $colors = ['contact' => '#54E0C5', 'start_project' => '#F2BF04', 'chatbot' => '#A78BFA'];

        return [
            'labels' => $days->map(fn ($day) => $day->locale(app()->getLocale())->format('j/n'))->all(),
            'datasets' => collect($colors)->map(fn (string $color, string $form) => [
                'label' => __('submissions.forms.'.$form),
                'data' => $days->map(fn ($day) => $counts->get($day->format('Y-m-d'), collect())->where('form', $form)->count())->all(),
                'backgroundColor' => $color,
                'borderRadius' => 6,
                'maxBarThickness' => 28,
            ])->values()->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => [
                'x' => ['stacked' => true, 'grid' => ['display' => false]],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
