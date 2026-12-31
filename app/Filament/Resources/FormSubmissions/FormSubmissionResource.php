<?php

namespace App\Filament\Resources\FormSubmissions;

use App\Filament\Actions\ExcelExport;
use App\Filament\Resources\FormSubmissions\Pages\EditFormSubmission;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Jobs\SendSubmissionMail;
use App\Models\FormSubmission;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class FormSubmissionResource extends Resource
{
    protected static ?string $model = FormSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.messages');
    }

    public static function getModelLabel(): string
    {
        return __('submissions.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('submissions.many');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = FormSubmission::query()->where('status', 'new')->count();

        return $count ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('submissions.manage'))->schema([
                Select::make('status')->label(__('submissions.status'))->options(self::statuses())->required(),
                Textarea::make('internal_note')->label(__('submissions.note'))->rows(6),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('submissions.sender'))->columns(2)->schema([
                TextEntry::make('form')->label(__('submissions.form'))->formatStateUsing(fn ($state) => __('submissions.forms.'.$state)),
                TextEntry::make('created_at')->label(__('submissions.date'))->dateTime(),
                TextEntry::make('name')->label(__('submissions.name')),
                TextEntry::make('email')->label(__('submissions.email'))->copyable(),
                TextEntry::make('phone')->label(__('submissions.phone'))->copyable(),
                TextEntry::make('company')->label(__('submissions.company'))->placeholder('—'),
                TextEntry::make('sector')->label(__('submissions.sector'))->placeholder('—'),
                TextEntry::make('services')->label(__('submissions.services'))->state(fn (FormSubmission $record) => implode(', ', $record->services ?? [])),
                TextEntry::make('message')->label(__('submissions.message'))->columnSpanFull(),
            ]),
            Section::make(__('submissions.tracking'))->columns(2)->collapsed()->schema([
                TextEntry::make('status')->label(__('submissions.status'))->formatStateUsing(fn ($state) => __('submissions.statuses.'.$state)),
                TextEntry::make('mail_status')->label(__('submissions.mail_status'))->formatStateUsing(fn ($state) => __('submissions.mail.'.$state)),
                TextEntry::make('mail_error')->label(__('submissions.mail_error'))->columnSpanFull()->placeholder('—'),
                TextEntry::make('page_url')->label(__('submissions.page'))->placeholder('—'),
                TextEntry::make('referrer')->label(__('submissions.referrer'))->placeholder('—'),
                TextEntry::make('utm_source')->label('UTM source')->placeholder('—'),
                TextEntry::make('utm_medium')->label('UTM medium')->placeholder('—'),
                TextEntry::make('utm_campaign')->label('UTM campaign')->placeholder('—'),
                TextEntry::make('ip')->label('IP')->placeholder('—'),
            ]),
            Section::make(__('submissions.note'))->schema([TextEntry::make('internal_note')->hiddenLabel()->placeholder('—')]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('is_starred')->label(__('submissions.starred'))->boolean()->sortable(),
                TextColumn::make('name')->label(__('submissions.name'))->searchable()->sortable()
                    ->weight(fn (FormSubmission $record) => $record->status === 'new' ? 'bold' : 'medium')
                    ->icon(fn (FormSubmission $record) => $record->status === 'new' ? Heroicon::ExclamationCircle : null),
                TextColumn::make('email')->label(__('submissions.email'))->searchable()->copyable(),
                TextColumn::make('phone')->label(__('submissions.phone'))->searchable(),
                TextColumn::make('services')->label(__('submissions.services'))->state(fn (FormSubmission $record) => implode(', ', $record->services ?? []))->limit(30),
                TextColumn::make('form')->label(__('submissions.form'))->badge()->formatStateUsing(fn ($state) => __('submissions.forms.'.$state))
                    ->color(fn ($state) => $state === 'contact' ? 'info' : 'primary')->sortable(),
                TextColumn::make('locale')->label(__('submissions.locale'))->badge()->sortable(),
                TextColumn::make('status')->label(__('submissions.status'))->badge()->formatStateUsing(fn ($state) => __('submissions.statuses.'.$state))
                    ->color(fn ($state) => match ($state) {
                        'new' => 'danger', 'read' => 'warning', 'replied' => 'success', default => 'gray'
                    })->sortable(),
                TextColumn::make('mail_status')->label(__('submissions.mail_status'))->badge()->formatStateUsing(fn ($state) => __('submissions.mail.'.$state))
                    ->color(fn ($state) => match ($state) {
                        'sent' => 'success', 'failed' => 'danger', default => 'warning'
                    }),
                TextColumn::make('created_at')->label(__('submissions.date'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('form')->label(__('submissions.form'))->options(['contact' => __('submissions.forms.contact'), 'start_project' => __('submissions.forms.start_project'), 'chatbot' => __('submissions.forms.chatbot')]),
                SelectFilter::make('status')->label(__('submissions.status'))->options(self::statuses()),
                SelectFilter::make('locale')->label(__('submissions.locale'))->options(['ar' => 'العربية', 'en' => 'English']),
                SelectFilter::make('service')->label(__('submissions.services'))
                    ->options(fn () => Service::query()->pluck('slug', 'slug')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereJsonContains('services', $data['value']) : $query),
                SelectFilter::make('mail_status')->label(__('submissions.mail_status'))
                    ->options(['pending' => __('submissions.mail.pending'), 'sent' => __('submissions.mail.sent'), 'failed' => __('submissions.mail.failed')]),
                Filter::make('date')->label(__('submissions.date'))->schema([
                    DatePicker::make('from')->label(__('submissions.from')),
                    DatePicker::make('to')->label(__('submissions.to')),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($data['to'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
                Filter::make('source')->label(__('submissions.source'))->schema([
                    TextInput::make('utm_source')->label('UTM source'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['utm_source'] ?? null, fn (Builder $query, $source) => $query->where('utm_source', 'like', '%'.$source.'%'))),
                Filter::make('starred')->label(__('submissions.starred'))->query(fn (Builder $query) => $query->where('is_starred', true)),
                Filter::make('mail_failed')->label(__('submissions.mail_failed'))->query(fn (Builder $query) => $query->where('mail_status', 'failed')),
            ])
            ->recordActions([
                ViewAction::make(), EditAction::make(),
                Action::make('star')->label(fn (FormSubmission $record) => $record->is_starred ? __('submissions.unstar') : __('submissions.star'))
                    ->icon(Heroicon::OutlinedStar)->authorize('update')->action(fn (FormSubmission $record) => $record->update(['is_starred' => ! $record->is_starred])),
                Action::make('status')->label(__('submissions.change_status'))->icon(Heroicon::OutlinedPencilSquare)->authorize('update')
                    ->schema([Select::make('status')->options(self::statuses())->required()])
                    ->fillForm(fn (FormSubmission $record) => ['status' => $record->status])
                    ->action(fn (FormSubmission $record, array $data) => $record->update(['status' => $data['status']])),
                Action::make('resend')->label(__('submissions.resend'))->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (FormSubmission $record) => $record->mail_status === 'failed')->authorize('update')
                    ->action(function (FormSubmission $record): void {
                        $record->update(['mail_status' => 'pending', 'mail_error' => null]);
                        SendSubmissionMail::dispatch($record->id);
                        Notification::make()->success()->title(__('submissions.queued'))->send();
                    }),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('mark_read')->label(__('submissions.mark_read'))->authorizeIndividualRecords('update')
                    ->action(fn (Collection $records) => $records->each(fn (FormSubmission $record) => $record->update(['status' => 'read', 'read_at' => now(), 'read_by' => auth()->id()])))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('mark_unread')->label(__('submissions.mark_unread'))->authorizeIndividualRecords('update')
                    ->action(fn (Collection $records) => $records->each(fn (FormSubmission $record) => $record->update(['status' => 'new', 'read_at' => null, 'read_by' => null])))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('archive')->label(__('submissions.archive'))->authorizeIndividualRecords('update')
                    ->action(fn (Collection $records) => $records->each(fn (FormSubmission $record) => $record->update(['status' => 'closed'])))
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
                ExcelExport::bulk(self::exportColumns(), 'submissions'),
            ])]);
    }

    public static function exportColumns(): array
    {
        return array_combine(
            ['id', 'form', 'name', 'email', 'phone', 'company', 'sector', 'services', 'message', 'status', 'mail_status', 'created_at'],
            array_map(fn ($key) => __('submissions.'.$key), ['id', 'form', 'name', 'email', 'phone', 'company', 'sector', 'services', 'message', 'status', 'mail_status', 'date'])
        );
    }

    private static function statuses(): array
    {
        return ['new' => __('submissions.statuses.new'), 'read' => __('submissions.statuses.read'), 'replied' => __('submissions.statuses.replied'), 'closed' => __('submissions.statuses.closed')];
    }

    public static function getPages(): array
    {
        return ['index' => ListFormSubmissions::route('/'), 'view' => ViewFormSubmission::route('/{record}'), 'edit' => EditFormSubmission::route('/{record}/edit')];
    }
}
