<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentSubmissions extends TableWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('submissions.recent'))
            ->query(fn (): Builder => FormSubmission::query()->latest()->limit(6))
            ->paginated(false)
            ->recordUrl(fn (FormSubmission $record) => FormSubmissionResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('all')->label(__('admin.dashboard.view_all'))->link()->url(FormSubmissionResource::getUrl()),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInbox)->emptyStateHeading(__('admin.dashboard.no_messages'))
            ->columns([
                TextColumn::make('name')->label(__('submissions.name'))->weight('medium')
                    ->description(fn (FormSubmission $record) => $record->company ?: $record->email),
                TextColumn::make('form')->label(__('submissions.form'))->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => __('submissions.forms.'.$state)),
                TextColumn::make('status')->label(__('submissions.status'))->badge()
                    ->formatStateUsing(fn ($state) => __('submissions.statuses.'.$state))
                    ->color(fn (?string $state) => match ($state) {
                        'new' => 'warning', 'read' => 'info', 'replied' => 'success', default => 'gray',
                    }),
                TextColumn::make('created_at')->label(__('submissions.date'))->since()
                    ->tooltip(fn (FormSubmission $record) => $record->created_at->format('Y-m-d H:i')),
            ]);
    }
}
