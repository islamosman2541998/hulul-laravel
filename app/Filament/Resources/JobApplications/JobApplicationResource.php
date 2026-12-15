<?php

namespace App\Filament\Resources\JobApplications;

use App\Filament\Actions\ExcelExport;
use App\Filament\Resources\JobApplications\Pages\EditJobApplication;
use App\Filament\Resources\JobApplications\Pages\ListJobApplications;
use App\Filament\Resources\JobApplications\Pages\ViewJobApplication;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Jobs\SendJobApplicationMail;
use App\Models\JobApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/** Applications sent from /jobs: who applied, for which position, their CV (private file), and where it stands. */
class JobApplicationResource extends Resource
{
    protected static ?string $model = JobApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.jobs');
    }

    public static function getModelLabel(): string
    {
        return __('jobs.applications.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('jobs.applications.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('jobs.applications.nav');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'editor']) ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = JobApplication::query()->where('status', 'new')->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('jobs.applications.new_badge');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function statuses(): array
    {
        return collect(JobApplication::STATUSES)->mapWithKeys(fn ($s) => [$s => __('jobs.statuses.'.$s)])->all();
    }

    public static function statusColor(?string $state): string
    {
        return match ($state) {
            'new' => 'danger', 'reviewing' => 'warning', 'shortlisted', 'interview' => 'info', 'hired' => 'success', default => 'gray',
        };
    }

    /** Download of the CV from the private disk (the dashboard is the only way to reach it). */
    public static function downloadCvAction(string $name = 'cv'): Action
    {
        return Action::make($name)->label(__('jobs.applications.download_cv'))->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (JobApplication $record) => filled($record->cv_path))
            ->action(function (JobApplication $record): ?StreamedResponse {
                if (! $record->hasCv()) {
                    Notification::make()->danger()->title(__('jobs.applications.cv_missing'))->send();

                    return null;
                }

                return Storage::disk(JobApplication::DISK)->download($record->cv_path, $record->cv_name);
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('jobs.applications.manage'))->schema([
                Select::make('status')->label(__('submissions.status'))->options(self::statuses())->required()->native(false),
                Textarea::make('internal_note')->label(__('submissions.note'))->rows(6),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $J = fn (string $k) => __('jobs.front.'.$k);

        return $schema->components([
            Section::make(__('jobs.applications.applicant'))->columns(2)->schema([
                TextEntry::make('vacancy_title')->label(__('jobs.applications.position'))
                    ->state(fn (JobApplication $record) => $record->positionLabel())->weight('bold')
                    ->url(fn (JobApplication $record) => $record->vacancy_id ? VacancyResource::getUrl('edit', ['record' => $record->vacancy_id]) : null),
                TextEntry::make('created_at')->label(__('submissions.date'))->dateTime(),
                TextEntry::make('name')->label(__('submissions.name')),
                TextEntry::make('email')->label(__('submissions.email'))->copyable(),
                TextEntry::make('phone')->label(__('submissions.phone'))->copyable(),
                TextEntry::make('city')->label($J('city'))->placeholder('—'),
                TextEntry::make('experience_years')->label($J('experience'))->placeholder('—'),
                TextEntry::make('expected_salary')->label($J('salary'))->placeholder('—'),
                TextEntry::make('linkedin_url')->label($J('linkedin'))->placeholder('—')->url(fn ($state) => $state)->openUrlInNewTab(),
                TextEntry::make('portfolio_url')->label($J('portfolio'))->placeholder('—')->url(fn ($state) => $state)->openUrlInNewTab(),
                TextEntry::make('cv_name')->label(__('jobs.applications.cv'))
                    ->state(fn (JobApplication $record) => $record->cv_name.' ('.Number::fileSize($record->cv_size).')')
                    ->suffixAction(self::downloadCvAction('cv_inline')->iconButton())->columnSpanFull(),
                TextEntry::make('message')->label($J('message'))->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('submissions.tracking'))->columns(2)->collapsed()->schema([
                TextEntry::make('status')->label(__('submissions.status'))->badge()
                    ->formatStateUsing(fn ($state) => __('jobs.statuses.'.$state))->color(fn ($state) => self::statusColor($state)),
                TextEntry::make('mail_status')->label(__('submissions.mail_status'))->formatStateUsing(fn ($state) => __('submissions.mail.'.$state)),
                TextEntry::make('mail_error')->label(__('submissions.mail_error'))->columnSpanFull()->placeholder('—'),
                TextEntry::make('locale')->label(__('submissions.locale')),
                TextEntry::make('page_url')->label(__('submissions.page'))->placeholder('—'),
                TextEntry::make('referrer')->label(__('submissions.referrer'))->placeholder('—'),
                TextEntry::make('utm_source')->label('UTM source')->placeholder('—'),
                TextEntry::make('utm_campaign')->label('UTM campaign')->placeholder('—'),
                TextEntry::make('ip')->label('IP')->placeholder('—'),
            ]),
            Section::make(__('submissions.note'))->schema([TextEntry::make('internal_note')->hiddenLabel()->placeholder('—')]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $J = fn (string $k) => __('jobs.front.'.$k);

        return $table->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('is_starred')->label(__('submissions.starred'))->boolean()->sortable(),
                TextColumn::make('name')->label(__('submissions.name'))->searchable()->sortable()
                    ->weight(fn (JobApplication $record) => $record->status === 'new' ? 'bold' : 'medium')
                    ->icon(fn (JobApplication $record) => $record->status === 'new' ? Heroicon::ExclamationCircle : null)
                    ->description(fn (JobApplication $record) => $record->email),
                TextColumn::make('vacancy_title')->label(__('jobs.applications.position'))->searchable()->limit(40)
                    ->state(fn (JobApplication $record) => $record->positionLabel()),
                TextColumn::make('phone')->label(__('submissions.phone'))->searchable()->toggleable(),
                TextColumn::make('experience_years')->label($J('experience'))->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('city')->label($J('city'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label(__('submissions.status'))->badge()->sortable()
                    ->formatStateUsing(fn ($state) => __('jobs.statuses.'.$state))->color(fn ($state) => self::statusColor($state)),
                TextColumn::make('mail_status')->label(__('submissions.mail_status'))->badge()->formatStateUsing(fn ($state) => __('submissions.mail.'.$state))
                    ->color(fn ($state) => match ($state) {
                        'sent' => 'success', 'failed' => 'danger', default => 'warning'
                    })->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label(__('submissions.date'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('vacancy_id')->label(__('jobs.applications.position'))->relationship('vacancy', 'title')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->title)->preload(),
                Filter::make('general')->label(__('jobs.open_application'))->query(fn (Builder $query) => $query->whereNull('vacancy_id')),
                SelectFilter::make('status')->label(__('submissions.status'))->options(self::statuses())->multiple(),
                Filter::make('date')->label(__('submissions.date'))->schema([
                    DatePicker::make('from')->label(__('submissions.from')),
                    DatePicker::make('to')->label(__('submissions.to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($data['to'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
                Filter::make('starred')->label(__('submissions.starred'))->query(fn (Builder $query) => $query->where('is_starred', true)),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(), EditAction::make(),
                self::downloadCvAction(),
                Action::make('star')->label(fn (JobApplication $record) => $record->is_starred ? __('submissions.unstar') : __('submissions.star'))
                    ->icon(Heroicon::OutlinedStar)->action(fn (JobApplication $record) => $record->update(['is_starred' => ! $record->is_starred])),
                Action::make('status')->label(__('jobs.applications.change_status'))->icon(Heroicon::OutlinedPencilSquare)
                    ->schema([Select::make('status')->options(self::statuses())->required()])
                    ->fillForm(fn (JobApplication $record) => ['status' => $record->status])
                    ->action(fn (JobApplication $record, array $data) => $record->update(['status' => $data['status']])),
                Action::make('resend')->label(__('submissions.resend'))->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (JobApplication $record) => $record->mail_status === 'failed')
                    ->action(function (JobApplication $record): void {
                        $record->update(['mail_status' => 'pending', 'mail_error' => null]);
                        SendJobApplicationMail::dispatch($record->id);
                        Notification::make()->success()->title(__('submissions.queued'))->send();
                    }),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('set_status')->label(__('jobs.applications.change_status'))->icon(Heroicon::OutlinedPencilSquare)
                    ->schema([Select::make('status')->options(self::statuses())->required()])
                    ->action(fn (Collection $records, array $data) => $records->each(fn (JobApplication $record) => $record->update(['status' => $data['status']])))
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
                RestoreBulkAction::make(),
                ForceDeleteBulkAction::make()->visible(fn () => auth()->user()?->hasRole('super_admin')),
                ExcelExport::bulk(self::exportColumns(), 'job-applications'),
            ])]);
    }

    public static function exportColumns(): array
    {
        $J = fn (string $k) => __('jobs.front.'.$k);

        return [
            'id' => __('submissions.id'), 'vacancy_title' => __('jobs.applications.position'), 'name' => __('submissions.name'),
            'email' => __('submissions.email'), 'phone' => __('submissions.phone'), 'city' => $J('city'),
            'experience_years' => $J('experience'), 'expected_salary' => $J('salary'), 'linkedin_url' => $J('linkedin'),
            'portfolio_url' => $J('portfolio'), 'message' => $J('message'), 'status' => __('submissions.status'), 'created_at' => __('submissions.date'),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => ListJobApplications::route('/'), 'view' => ViewJobApplication::route('/{record}'), 'edit' => EditJobApplication::route('/{record}/edit')];
    }
}
