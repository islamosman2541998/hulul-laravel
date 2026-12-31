<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * Roles (System > Roles, the Filament Shield resource) are managed by Super Admins only, never by a permission.
 * The Super Admin role itself cannot be renamed or deleted: the whole dashboard depends on it.
 * Registered by Filament Shield (register_role_policy in config/filament-shield.php).
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Role $role): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isSuperAdmin() && $role->name !== User::SUPER_ADMIN;
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->isSuperAdmin() && $role->name !== User::SUPER_ADMIN;
    }

    /** Roles are deleted one at a time, so the Super Admin role is never deleted with others. */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
