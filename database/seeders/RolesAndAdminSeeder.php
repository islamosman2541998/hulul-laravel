<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Roles from spec 7.6 + the first Super Admin.
 * The admin login comes from ADMIN_EMAIL / ADMIN_PASSWORD in .env (never hard-coded here).
 */
class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        $email = env('ADMIN_EMAIL', 'admin@hulul.test');
        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        $admin = User::firstOrCreate(
            ['email' => $email],
            ['name' => env('ADMIN_NAME', 'Hulul Admin'), 'password' => $password, 'locale' => 'ar', 'email_verified_at' => now()],
        );
        $admin->syncRoles(['super_admin']);

        if (! env('ADMIN_PASSWORD') && $admin->wasRecentlyCreated) {
            $this->command?->warn("ADMIN_PASSWORD is not set. Generated password for {$email}: {$password}");
        }
    }
}
