<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
use UnitEnum;

/**
 * Dashboard users and their roles. Super Admins only (App\Policies\UserPolicy).
 * The last active Super Admin cannot be deleted, switched off or lose the role.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.system');
    }

    public static function getModelLabel(): string
    {
        return __('admin.users.one');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.users.many');
    }

    /** Arabic/English name of a default role; a role added in the dashboard shows its own name. */
    public static function roleLabel(string $name): string
    {
        return Lang::has('admin.roles.'.$name) ? __('admin.roles.'.$name) : $name;
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.users.'.$k);

        return $schema->columns(1)->components([
            Section::make($t('account'))->columns(2)->schema([
                TextInput::make('name')->label($t('name'))->required()->maxLength(120),
                TextInput::make('email')->label($t('email'))->email()->required()->maxLength(190)
                    ->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('password')->label($t('password'))->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText(fn (string $operation) => $operation === 'edit' ? $t('password_help') : null)
                    ->rule(Password::default())->confirmed()->autocomplete('new-password')
                    ->dehydrated(fn (?string $state) => filled($state)),
                TextInput::make('password_confirmation')->label($t('password_confirmation'))->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->autocomplete('new-password')->dehydrated(false),
            ]),
            Section::make($t('access'))->description($t('access_help'))->schema([
                CheckboxList::make('roles')->label($t('roles'))
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $role) => static::roleLabel($role->name))
                    ->required()->columns(2)
                    ->rule(fn (?User $record) => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $superAdminRoleId = Role::query()->where('name', User::SUPER_ADMIN)->value('id');
                        if ($record?->isLastActiveSuperAdmin() && ! in_array((string) $superAdminRoleId, array_map('strval', (array) $value), true)) {
                            $fail(__('admin.users.last_admin_role'));
                        }
                    }),
                Toggle::make('is_active')->label($t('is_active'))->helperText($t('is_active_help'))->default(true)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false)
                    ->rule(fn (?User $record) => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (! $value && $record?->isLastActiveSuperAdmin()) {
                            $fail(__('admin.users.last_admin_active'));
                        }
                    }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('admin.users.'.$k);

        return $table
            ->defaultSort('created_at')
            ->modifyQueryUsing(fn ($query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label($t('name'))->searchable()->sortable()->weight('medium')
                    ->description(fn (User $record) => $record->is(auth()->user()) ? $t('you') : null),
                TextColumn::make('email')->label($t('email'))->searchable()->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('roles.name')->label($t('roles'))->badge()
                    ->formatStateUsing(fn (string $state) => static::roleLabel($state))
                    ->color(fn (string $state) => $state === User::SUPER_ADMIN ? 'primary' : 'gray'),
                IconColumn::make('is_active')->label($t('is_active'))->boolean(),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->date()->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')->label($t('roles'))->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $role) => static::roleLabel($role->name)),
                TernaryFilter::make('is_active')->label($t('is_active')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
