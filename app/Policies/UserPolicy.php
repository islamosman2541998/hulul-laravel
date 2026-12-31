<?php

namespace App\Policies;

use App\Models\User;

/**
 * Dashboard users are managed by Super Admins only. This is not a Shield permission on purpose:
 * a user who could manage users could give themselves any role.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    /** Never your own account, and never the last active Super Admin. */
    public function delete(User $user, User $model): bool
    {
        return $user->isSuperAdmin() && ! $user->is($model) && ! $model->isLastActiveSuperAdmin();
    }

    /** Users are deleted one at a time, so each delete is checked. */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
