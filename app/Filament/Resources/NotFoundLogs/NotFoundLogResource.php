<?php

namespace App\Filament\Resources\NotFoundLogs;

use App\Filament\Resources\NotFoundLogs\Pages\ManageNotFoundLogs;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Links that returned 404 (spec 6.5), most hit first, with a "make a redirect" action. */
class NotFoundLogResource extends Resource
{
    protected static ?string $model = NotFoundLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.seo');
    }

    public static function getModelLabel(): string
    {
        return __('admin.not_found.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.not_found.many');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = NotFoundLog::query()->where('last_seen_at', '>=', now()->subDays(7))->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('admin.not_found.badge');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('admin.not_found.'.$k);

        return $table
            ->defaultSort('hits', 'desc')
            ->columns([
                TextColumn::make('path')->label($t('path'))->formatStateUsing(fn ($state) => '/'.$state)->searchable()->wrap()
                    ->extraAttributes(['dir' => 'ltr'])->weight('medium')
                    ->url(fn (NotFoundLog $r) => url('/'.$r->path))->openUrlInNewTab(),
                TextColumn::make('hits')->label($t('hits'))->numeric()->sortable(),
                TextColumn::make('referrer')->label($t('referrer'))->wrap()->limit(60)->placeholder('—')->extraAttributes(['dir' => 'ltr'])->toggleable(),
                TextColumn::make('last_seen_at')->label($t('last_seen'))->since()->sortable(),
                TextColumn::make('created_at')->label($t('first_seen'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('redirect')->label($t('make_redirect'))->icon(Heroicon::OutlinedArrowUturnRight)->color('primary')
                    ->authorize(fn (NotFoundLog $record) => (auth()->user()?->can('create', Redirect::class) ?? false) && auth()->user()->can('delete', $record))
                    ->modalHeading(fn (NotFoundLog $r) => $t('make_redirect').': '."\u{2066}/".$r->path."\u{2069}")
                    ->schema([
                        TextInput::make('to_path')->label(__('admin.redirects.to'))->helperText(__('admin.redirects.to_help'))
                            ->required()->maxLength(250)->extraInputAttributes(['dir' => 'ltr']),
                        Select::make('status')->label(__('admin.redirects.status'))
                            ->options([301 => __('admin.redirects.s301'), 302 => __('admin.redirects.s302')])->default(301)->required()->native(false),
                    ])
                    ->action(function (NotFoundLog $r, array $data) use ($t) {
                        Redirect::query()->updateOrCreate(['from_path' => $r->path], ['to_path' => $data['to_path'], 'status' => $data['status'], 'is_active' => true, 'note' => 'from 404 log']);
                        $r->delete();
                        Notification::make()->success()->title($t('redirect_done'))->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotFoundLogs::route('/')];
    }
}
