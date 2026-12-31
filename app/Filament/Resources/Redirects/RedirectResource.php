<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use UnitEnum;

/** Redirects from old links (spec 6.5). Slug changes add theirs automatically. */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.seo');
    }

    public static function getModelLabel(): string
    {
        return __('admin.redirects.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.redirects.many');
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.redirects.'.$k);

        return $schema->columns(1)->components([
            TextInput::make('from_path')->label($t('from'))->helperText($t('from_help'))->required()->maxLength(250)
                ->prefix(url('/').'/')->extraInputAttributes(['dir' => 'ltr'])
                ->dehydrateStateUsing(fn ($state) => Redirect::clean((string) $state))
                ->rule(fn ($record) => Rule::unique('redirects', 'from_path')->ignore($record?->id))
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if (Redirect::clean((string) $value) === '') {
                        $fail(__('admin.redirects.from_home'));
                    }
                }),
            TextInput::make('to_path')->label($t('to'))->helperText($t('to_help'))->required()->maxLength(250)
                ->extraInputAttributes(['dir' => 'ltr'])
                ->rule(fn ($get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                    if (! preg_match('#^https?://#', (string) $value) && Redirect::clean((string) $value) === Redirect::clean((string) $get('from_path'))) {
                        $fail(__('admin.redirects.loop'));
                    }
                }),
            Select::make('status')->label($t('status'))->options([301 => $t('s301'), 302 => $t('s302')])->default(301)->required()->native(false),
            Toggle::make('is_active')->label(__('admin.common.is_active'))->default(true),
            TextInput::make('note')->label($t('note'))->maxLength(250),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('admin.redirects.'.$k);

        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('from_path')->label($t('from'))->formatStateUsing(fn ($state) => '/'.$state)->searchable()->wrap()
                    ->extraAttributes(['dir' => 'ltr'])->weight('medium'),
                TextColumn::make('to_path')->label($t('to'))->formatStateUsing(fn ($state) => preg_match('#^https?://#', $state) ? $state : '/'.$state)
                    ->searchable()->wrap()->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('status')->label($t('status'))->badge()->color(fn ($state) => $state == 301 ? 'success' : 'warning'),
                TextColumn::make('hits')->label($t('hits'))->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label($t('last_hit'))->since()->sortable()->placeholder('—'),
                TextColumn::make('note')->label($t('note'))->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')->label(__('admin.common.is_active'))
                    ->disabled(fn (Redirect $record) => ! (auth()->user()?->can('update', $record) ?? false)),
            ])
            ->filters([
                SelectFilter::make('status')->label($t('status'))->options([301 => '301', 302 => '302']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirects::route('/')];
    }
}
