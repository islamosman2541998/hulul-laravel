<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Models\JobApplication;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** The latest job applications. Shown to users who can open job applications (HR, Super Admin). */
class RecentApplications extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', JobApplication::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.dashboard.recent_applications'))
            ->query(fn (): Builder => JobApplication::query()->latest()->limit(6))
            ->paginated(false)
            ->recordUrl(fn (JobApplication $record) => JobApplicationResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('all')->label(__('admin.dashboard.view_all'))->link()->url(JobApplicationResource::getUrl()),
            ])
            ->emptyStateIcon(Heroicon::OutlinedInbox)->emptyStateHeading(__('admin.dashboard.no_applications'))
            ->columns([
                TextColumn::make('name')->label(__('submissions.name'))->weight('medium')
                    ->description(fn (JobApplication $record) => $record->city),
                TextColumn::make('vacancy_title')->label(__('jobs.applications.position'))
                    ->state(fn (JobApplication $record) => $record->positionLabel()),
                TextColumn::make('status')->label(__('submissions.status'))->badge()
                    ->formatStateUsing(fn ($state) => __('jobs.statuses.'.$state))
                    ->color(fn (?string $state) => JobApplicationResource::statusColor($state)),
                TextColumn::make('created_at')->label(__('submissions.date'))->since()
                    ->tooltip(fn (JobApplication $record) => $record->created_at->format('Y-m-d H:i')),
            ]);
    }
}
