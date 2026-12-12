<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentSubmissions extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'editor']) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('submissions.recent'))
            ->query(fn (): Builder => FormSubmission::query()->latest()->limit(5))
            ->columns([
                TextColumn::make('name')->label(__('submissions.name')),
                TextColumn::make('form')->label(__('submissions.form'))->formatStateUsing(fn ($state) => __('submissions.forms.'.$state)),
                TextColumn::make('status')->label(__('submissions.status'))->formatStateUsing(fn ($state) => __('submissions.statuses.'.$state)),
                TextColumn::make('created_at')->label(__('submissions.date'))->since(),
            ])
            ->recordActions([
                ViewAction::make()->url(fn (FormSubmission $record) => FormSubmissionResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
