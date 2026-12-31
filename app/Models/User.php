<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use LogicException;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active', 'locale', 'notify_database', 'notify_email'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Full access to the dashboard, including users and roles (config/filament-shield.php). */
    public const SUPER_ADMIN = 'super_admin';

    /** Default dashboard roles; their permissions are seeded by the 2026_12_31 roles migration. */
    public const ROLES = [self::SUPER_ADMIN, 'editor', 'seo', 'hr', 'sales'];

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            if ($user->isLastActiveSuperAdmin()) {
                throw new LogicException('The last active Super Admin cannot be deleted.');
            }
        });
    }

    /** Any role opens the dashboard; what the user sees inside depends on the role's permissions. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->roles->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::SUPER_ADMIN);
    }

    /** True for the only active Super Admin left: it cannot be deleted, switched off or lose the role. */
    public function isLastActiveSuperAdmin(): bool
    {
        if (! $this->exists || ! $this->getOriginal('is_active') || ! $this->isSuperAdmin()) {
            return false;
        }

        return ! static::query()->role(self::SUPER_ADMIN)->where('is_active', true)->whereKeyNot($this->getKey())->exists();
    }

    /**
     * Active users allowed to do $permission: Super Admins, and users given it through a role or directly.
     *
     * @param  Builder<User>  $query
     */
    public function scopePermittedTo(Builder $query, string $permission): void
    {
        $query->where('is_active', true)->where(function (Builder $query) use ($permission): void {
            $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', self::SUPER_ADMIN))
                ->orWhereHas('roles.permissions', fn (Builder $permissions) => $permissions->where('name', $permission))
                ->orWhereHas('permissions', fn (Builder $permissions) => $permissions->where('name', $permission));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notify_database' => 'boolean',
            'notify_email' => 'boolean',
        ];
    }
}
