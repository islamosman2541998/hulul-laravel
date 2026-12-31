<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Dashboard permissions (the Filament Shield keys checked by app/Policies and the settings pages) and the default roles.
 *
 * - super_admin gets every permission through the gate (config/filament-shield.php), so it needs no rows.
 * - A role gets its default permissions only while it has none, so permissions changed in the dashboard
 *   (System > Roles) are kept when this runs again.
 * - admin@admin.com, when it exists, stays a Super Admin.
 */
return new class extends Migration
{
    private const GUARD = 'web';

    /** Every policy method (config/filament-shield.php policies.methods). */
    private const ACTIONS = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Restore', 'ForceDelete', 'ForceDeleteAny', 'RestoreAny', 'Replicate', 'Reorder'];

    /** Everything but deleting for good, which stays with Super Admins. */
    private const MANAGE = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Restore', 'RestoreAny', 'Replicate', 'Reorder'];

    /** Open and edit, no adding or deleting. */
    private const EDIT = ['ViewAny', 'View', 'Update'];

    private const MODELS = [
        'Branch', 'Category', 'Faq', 'FormSubmission', 'JobApplication', 'NotFoundLog', 'Page', 'Partner',
        'Post', 'Project', 'Redirect', 'Service', 'SuccessStory', 'Testimonial', 'Vacancy',
    ];

    private const PAGES = [
        'ManageLoginSettings', 'ManageBranding', 'ManageGeneral', 'ManageHero', 'ManageHome', 'ManageMail',
        'ManageMascots', 'ManageScripts', 'ManageSeo', 'ManageSocial', 'ManageTracking',
    ];

    private const WIDGETS = ['SubmissionStats', 'RecentSubmissions', 'SubmissionChart', 'SubmissionServicesChart'];

    /** @var array<string, array{manage?: list<string>, edit?: list<string>, view?: list<string>}> */
    private const ROLES = [
        // content editor: blog, works, services and the other site content, plus the home page sections
        'editor' => [
            'manage' => ['Post', 'Category', 'Project', 'Service', 'SuccessStory', 'Testimonial', 'Partner', 'Faq', 'Page', 'Branch'],
            'view' => ['ManageHome', 'ManageHero'],
        ],
        // SEO: redirects, 404 log and SEO settings, and edits the texts of the main content
        'seo' => [
            'manage' => ['Redirect', 'NotFoundLog'],
            'edit' => ['Post', 'Page', 'Service', 'Project', 'Category'],
            'view' => ['ManageSeo'],
        ],
        // HR: vacancies and job applications only
        'hr' => [
            'manage' => ['Vacancy', 'JobApplication'],
        ],
        // sales: contact form submissions and their dashboard charts only
        'sales' => [
            'manage' => ['FormSubmission'],
            'view' => self::WIDGETS,
        ],
    ];

    public function up(): void
    {
        foreach ($this->allPermissions() as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        Role::findOrCreate('super_admin', self::GUARD);

        foreach (self::ROLES as $name => $grants) {
            $role = Role::findOrCreate($name, self::GUARD);
            if ($role->permissions()->doesntExist()) {
                $role->syncPermissions($this->permissionsFor($grants));
            }
        }

        $admin = User::query()->where('email', 'admin@admin.com')->first();
        if ($admin && ! $admin->hasRole('super_admin')) {
            $admin->assignRole('super_admin');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::query()->whereIn('name', ['hr', 'sales'])->where('guard_name', self::GUARD)->delete();
        Permission::query()->whereIn('name', $this->allPermissions())->where('guard_name', self::GUARD)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return list<string> */
    private function allPermissions(): array
    {
        $names = [];
        foreach (self::MODELS as $model) {
            foreach (self::ACTIONS as $action) {
                $names[] = "{$action}:{$model}";
            }
        }
        foreach ([...self::PAGES, ...self::WIDGETS] as $entity) {
            $names[] = "View:{$entity}";
        }

        return $names;
    }

    /**
     * @param  array{manage?: list<string>, edit?: list<string>, view?: list<string>}  $grants
     * @return list<string>
     */
    private function permissionsFor(array $grants): array
    {
        $names = [];
        foreach (['manage' => self::MANAGE, 'edit' => self::EDIT] as $key => $actions) {
            foreach ($grants[$key] ?? [] as $model) {
                foreach ($actions as $action) {
                    $names[] = "{$action}:{$model}";
                }
            }
        }
        foreach ($grants['view'] ?? [] as $entity) {
            $names[] = "View:{$entity}";
        }

        return array_values(array_unique($names));
    }
};
