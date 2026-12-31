<?php

namespace App\Filament\Resources\ChatConversations;

use App\Filament\Resources\ChatConversations\Pages\ListChatConversations;
use App\Filament\Resources\ChatConversations\Pages\ViewChatConversation;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\ChatConversation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/** The site chat log: what visitors asked the assistant and what it answered. Read only. */
class ChatConversationResource extends Resource
{
    protected static ?string $model = ChatConversation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.messages');
    }

    public static function getModelLabel(): string
    {
        return __('admin.chat_log.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.chat_log.many');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.chat_log.details'))->columns(3)->schema([
                TextEntry::make('created_at')->label(__('admin.chat_log.started'))->dateTime(),
                TextEntry::make('locale')->label(__('admin.chat_log.locale'))->badge(),
                TextEntry::make('provider')->label(__('admin.chat_log.provider'))->placeholder('—')
                    ->formatStateUsing(fn (?string $state) => $state ? __('admin.chatbot.providers.'.$state) : null),
                TextEntry::make('page_url')->label(__('admin.chat_log.page'))->placeholder('—')->columnSpan(2),
                TextEntry::make('submission.name')->label(__('admin.chat_log.lead'))->placeholder(__('admin.chat_log.no_lead'))
                    ->url(fn (ChatConversation $record) => $record->form_submission_id && auth()->user()->can('View:FormSubmission')
                        ? FormSubmissionResource::getUrl('view', ['record' => $record->form_submission_id]) : null)
                    ->color('primary'),
            ]),
            Section::make(__('admin.chat_log.messages'))->schema([
                ViewEntry::make('messages')->hiddenLabel()->view('filament.chat-transcript'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('first_message')->label(__('admin.chat_log.first_message'))
                    ->state(fn (ChatConversation $record) => Str::limit(collect($record->messages)->firstWhere('role', 'user')['content'] ?? '', 70))
                    ->wrap(),
                TextColumn::make('visitor_messages')->label(__('admin.chat_log.count'))->numeric()->sortable(),
                IconColumn::make('form_submission_id')->label(__('admin.chat_log.lead'))->boolean()
                    ->state(fn (ChatConversation $record) => (bool) $record->form_submission_id),
                TextColumn::make('locale')->label(__('admin.chat_log.locale'))->badge()->sortable(),
                TextColumn::make('updated_at')->label(__('admin.chat_log.last'))->since()->sortable()
                    ->tooltip(fn (ChatConversation $record) => $record->updated_at?->toDateTimeString()),
            ])
            ->filters([
                TernaryFilter::make('lead')->label(__('admin.chat_log.lead'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('form_submission_id'),
                        false: fn (Builder $query) => $query->whereNull('form_submission_id'),
                    ),
            ])
            ->recordActions([ViewAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->recordUrl(fn (ChatConversation $record) => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatConversations::route('/'),
            'view' => ViewChatConversation::route('/{record}'),
        ];
    }
}
