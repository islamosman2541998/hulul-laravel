<?php

namespace App\Filament\Widgets;

use App\Models\FormSubmission;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class SubmissionChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 3;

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

        return [
            'labels' => $days->map(fn ($day) => $day->format('d/m'))->all(),
            'datasets' => collect(['contact', 'start_project'])->map(fn ($form) => [
                'label' => __('submissions.forms.'.$form),
                'data' => $days->map(fn ($day) => $counts->get($day->format('Y-m-d'), collect())->where('form', $form)->count())->all(),
            ])->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
