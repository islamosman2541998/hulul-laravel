<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions of the chatbot: its settings page (View:ManageChatbot) and the chat log (ChatConversation).
 * Super Admins get them through the gate. The sales role may read and delete the chat log, next to the
 * messages the chat sends them; anything else is given from System > Roles.
 */
return new class extends Migration
{
    private const GUARD = 'web';

    private const ACTIONS = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Restore', 'ForceDelete', 'ForceDeleteAny', 'RestoreAny', 'Replicate', 'Reorder'];

    private const SALES = ['ViewAny:ChatConversation', 'View:ChatConversation', 'Delete:ChatConversation', 'DeleteAny:ChatConversation'];

    public function up(): void
    {
        foreach ([...array_map(fn (string $action) => $action.':ChatConversation', self::ACTIONS), 'View:ManageChatbot'] as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        Role::query()->where('name', 'sales')->where('guard_name', self::GUARD)->first()?->givePermissionTo(self::SALES);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('guard_name', self::GUARD)
            ->where(fn ($query) => $query->where('name', 'like', '%:ChatConversation')->orWhere('name', 'View:ManageChatbot'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
