<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Settings\ManageHome;
use App\Filament\Pages\Settings\ManageMail;
use App\Filament\Resources\Branches\Pages\BranchHistory;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\NotFoundLogs\Pages\ManageNotFoundLogs;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Branch;
use App\Models\Faq;
use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\NotFoundLog;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\User;
use App\Models\Vacancy;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Dashboard users, roles and the permission each page checks (roles seeded by the 2026_12_31 roles migration). */
class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES_MIGRATION = 'database/migrations/2026_12_31_080747_seed_dashboard_roles_and_permissions.php';

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        return tap(User::factory()->create($attributes))->assignRole($role);
    }

    /** @return array<string, array{string, list<string>, list<string>}> */
    public static function rolePages(): array
    {
        $users = ['/admin/users', '/admin/users/create', '/admin/shield/roles', '/admin/shield/roles/create'];

        return [
            'content editor' => ['editor',
                ['/admin', '/admin/posts', '/admin/posts/create', '/admin/projects', '/admin/services', '/admin/categories', '/admin/success-stories', '/admin/manage-home'],
                ['/admin/form-submissions', '/admin/job-applications', '/admin/vacancies', '/admin/redirects', '/admin/manage-mail', '/admin/manage-scripts', '/admin/manage-login-settings', ...$users]],
            'seo' => ['seo',
                ['/admin/redirects', '/admin/not-found-logs', '/admin/manage-seo', '/admin/posts'],
                ['/admin/posts/create', '/admin/form-submissions', '/admin/vacancies', '/admin/manage-home', '/admin/manage-tracking', ...$users]],
            'hr' => ['hr',
                ['/admin', '/admin/vacancies', '/admin/vacancies/create', '/admin/job-applications'],
                ['/admin/posts', '/admin/form-submissions', '/admin/services', '/admin/manage-general', ...$users]],
            'sales' => ['sales',
                ['/admin', '/admin/form-submissions'],
                ['/admin/posts', '/admin/job-applications', '/admin/vacancies', '/admin/manage-mail', ...$users]],
        ];
    }

    #[DataProvider('rolePages')]
    public function test_each_role_opens_only_its_own_pages(string $role, array $allowed, array $refused): void
    {
        $this->actingAs($this->userWithRole($role));

        foreach ($allowed as $path) {
            $this->get($path)->assertOk();
        }
        foreach ($refused as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    /** @return array<string, array{string, string, class-string, bool}> */
    public static function abilities(): array
    {
        return [
            'editor deletes a post' => ['editor', 'delete', Post::class, true],
            'editor deletes a post for good' => ['editor', 'forceDelete', Post::class, false],
            'editor opens submissions' => ['editor', 'viewAny', FormSubmission::class, false],
            'seo edits a post' => ['seo', 'update', Post::class, true],
            'seo deletes a post' => ['seo', 'delete', Post::class, false],
            'seo adds a redirect' => ['seo', 'create', Redirect::class, true],
            'hr updates an application' => ['hr', 'update', JobApplication::class, true],
            'hr adds a vacancy' => ['hr', 'create', Vacancy::class, true],
            'hr opens submissions' => ['hr', 'viewAny', FormSubmission::class, false],
            'sales updates a submission' => ['sales', 'update', FormSubmission::class, true],
            'sales opens applications' => ['sales', 'viewAny', JobApplication::class, false],
            'sales opens users' => ['sales', 'viewAny', User::class, false],
            'super admin deletes a submission for good' => [User::SUPER_ADMIN, 'forceDelete', FormSubmission::class, true],
        ];
    }

    /** @param class-string $model */
    #[DataProvider('abilities')]
    public function test_policies_follow_the_role_permissions(string $role, string $ability, string $model, bool $expected): void
    {
        $user = $this->userWithRole($role);
        $subject = in_array($ability, ['viewAny', 'create'], true) ? $model : new $model;

        $this->assertSame($expected, $user->can($ability, $subject));
    }

    public function test_users_without_a_role_or_switched_off_cannot_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->userWithRole('editor', ['is_active' => false]))->get('/admin')->assertForbidden();
    }

    public function test_super_admin_adds_a_user_with_roles(): void
    {
        $this->actingAs($this->userWithRole(User::SUPER_ADMIN));
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/shield/roles')->assertOk();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Sara HR',
                'email' => 'sara@example.com',
                'password' => 'Strong-pass-2027',
                'password_confirmation' => 'Strong-pass-2027',
                'roles' => [Role::findByName('hr')->id, Role::findByName('sales')->id],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $sara = User::query()->where('email', 'sara@example.com')->firstOrFail();
        $this->assertEqualsCanonicalizing(['hr', 'sales'], $sara->getRoleNames()->all());
        $this->assertTrue($sara->can('viewAny', Vacancy::class));
        $this->assertFalse($sara->can('viewAny', Post::class));
    }

    public function test_a_user_needs_a_role_and_matching_passwords(): void
    {
        $this->actingAs($this->userWithRole(User::SUPER_ADMIN));

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'No Role', 'email' => 'norole@example.com', 'password' => 'Strong-pass-2027', 'password_confirmation' => 'Other-pass-2027', 'roles' => []])
            ->call('create')
            ->assertHasFormErrors(['roles' => 'required', 'password' => 'confirmed']);

        $this->assertDatabaseMissing('users', ['email' => 'norole@example.com']);
    }

    public function test_the_last_active_super_admin_keeps_the_role_and_stays_active(): void
    {
        $admin = $this->userWithRole(User::SUPER_ADMIN);
        $this->actingAs($admin);
        $editorRole = Role::findByName('editor')->id;

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['roles' => [$editorRole]])
            ->call('save')
            ->assertHasFormErrors(['roles']);
        $this->assertTrue($admin->fresh()->isSuperAdmin());

        $this->assertFalse($admin->can('delete', $admin));
        $this->expectException(LogicException::class);
        $admin->delete();
    }

    public function test_only_active_super_admins_count_towards_the_last_admin(): void
    {
        $admin = $this->userWithRole(User::SUPER_ADMIN);
        $otherAdmin = $this->userWithRole(User::SUPER_ADMIN);
        $inactiveAdmin = $this->userWithRole(User::SUPER_ADMIN, ['is_active' => false]);
        $this->assertFalse($admin->isLastActiveSuperAdmin());

        $otherAdmin->update(['is_active' => false]);

        $this->assertTrue($admin->fresh()->isLastActiveSuperAdmin());
        $this->assertFalse($inactiveAdmin->fresh()->isLastActiveSuperAdmin());
    }

    public function test_an_admin_can_be_demoted_or_deleted_while_another_admin_remains(): void
    {
        $current = $this->userWithRole(User::SUPER_ADMIN);
        $other = $this->userWithRole(User::SUPER_ADMIN);
        $this->actingAs($current);

        Livewire::test(EditUser::class, ['record' => $other->getRouteKey()])
            ->fillForm(['roles' => [Role::findByName('editor')->id], 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $other->refresh();
        $this->assertSame(['editor'], $other->getRoleNames()->all());
        $this->assertFalse($other->is_active);

        $this->assertTrue($current->can('delete', $other));
        $this->assertFalse($current->can('delete', $current), 'no one deletes their own account');
    }

    public function test_only_the_last_active_admin_blocks_deactivation(): void
    {
        $current = $this->userWithRole(User::SUPER_ADMIN);
        $other = $this->userWithRole(User::SUPER_ADMIN);
        $this->actingAs($current);
        $current->update(['is_active' => false]);

        Livewire::test(EditUser::class, ['record' => $other->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasFormErrors(['is_active']);
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_non_admins_cannot_edit_users_or_roles(): void
    {
        $editor = $this->userWithRole('editor');
        $this->actingAs($editor);

        Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])->assertForbidden();
        $this->get('/admin/users/'.$editor->getRouteKey().'/edit')->assertForbidden();
        $this->get('/admin/shield/roles/'.Role::findByName('editor')->getKey().'/edit')->assertForbidden();
        $this->assertFalse($editor->can('update', Role::findByName('editor')));
    }

    public function test_the_super_admin_role_cannot_be_renamed_or_deleted(): void
    {
        $admin = $this->userWithRole(User::SUPER_ADMIN);
        $superAdminRole = Role::findByName(User::SUPER_ADMIN);

        $this->assertFalse($admin->can('update', $superAdminRole));
        $this->assertFalse($admin->can('delete', $superAdminRole));
        $this->assertTrue($admin->can('update', Role::findByName('editor')));
    }

    public function test_settings_pages_need_their_permission(): void
    {
        $editor = $this->userWithRole('editor');

        Livewire::actingAs($editor)->test(ManageHome::class)->assertOk();
        Livewire::actingAs($editor)->test(ManageMail::class)->assertForbidden();
    }

    public function test_seeded_permissions_cover_every_dashboard_page_resource_and_widget(): void
    {
        $seeded = Permission::query()->pluck('name')->all();

        $this->assertNotEmpty(FilamentShield::getEntitiesPermissions());
        $this->assertSame([], array_values(array_diff(FilamentShield::getEntitiesPermissions(), $seeded)));
    }

    public function test_roles_migration_keeps_dashboard_changes_and_keeps_the_production_admin(): void
    {
        $productionAdmin = User::factory()->create(['email' => 'admin@admin.com']);
        Role::findByName('editor')->syncPermissions(['ViewAny:Post']);
        Role::findByName('hr')->syncPermissions([]);

        (require base_path(self::ROLES_MIGRATION))->up();

        $this->assertSame(['ViewAny:Post'], Role::findByName('editor')->permissions->pluck('name')->all());
        $this->assertTrue(Role::findByName('hr')->hasPermissionTo('ViewAny:JobApplication'));
        $this->assertTrue($productionAdmin->fresh()->isSuperAdmin());
    }

    public function test_submission_alerts_go_to_users_who_can_open_submissions(): void
    {
        $admin = $this->userWithRole(User::SUPER_ADMIN);
        $sales = $this->userWithRole('sales');
        $this->userWithRole('editor');
        $this->userWithRole('sales', ['is_active' => false]);

        $recipients = User::query()->permittedTo('ViewAny:FormSubmission')->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$admin->id, $sales->id], $recipients);
    }

    public function test_restoring_a_version_needs_the_edit_permission(): void
    {
        $branch = Branch::create(['key' => 'cairo', 'name' => ['ar' => 'مكتب القاهرة', 'en' => 'Cairo office']]);
        $branch->update(['name' => ['ar' => 'مكتب الجيزة', 'en' => 'Giza office']]);
        $firstVersion = Activity::query()->where('subject_id', $branch->id)->oldest('id')->firstOrFail();
        Role::create(['name' => 'viewer', 'guard_name' => 'web'])->syncPermissions(['ViewAny:Branch', 'View:Branch']);

        Livewire::actingAs($this->userWithRole('viewer'))->test(BranchHistory::class, ['record' => $branch->id])
            ->assertActionHidden(TestAction::make('restore')->table($firstVersion));
        Livewire::actingAs($this->userWithRole('editor'))->test(BranchHistory::class, ['record' => $branch->id])
            ->assertActionVisible(TestAction::make('restore')->table($firstVersion));
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return array_combine(User::ROLES, array_map(fn (string $role) => [$role], User::ROLES));
    }

    /** Every resource and page of the panel, for every default role: open exactly when the role has its permission. */
    #[DataProvider('roles')]
    public function test_every_dashboard_page_follows_the_role_permissions(string $roleName): void
    {
        $this->actingAs($this->userWithRole($roleName));
        $role = Role::findByName($roleName);
        $isSuperAdmin = $roleName === User::SUPER_ADMIN;
        $panel = Filament::getPanel('admin');
        $checked = 0;

        foreach ($panel->getResources() as $resource) {
            $model = class_basename($resource::getModel());
            $allowed = $isSuperAdmin || (! in_array($model, ['User', 'Role'], true) && $role->hasPermissionTo("ViewAny:{$model}"));
            $this->get($resource::getUrl('index'))->assertStatus($allowed ? 200 : 403);
            $checked++;
        }
        foreach ($panel->getPages() as $page) {
            $allowed = $page === Dashboard::class || $isSuperAdmin || $role->hasPermissionTo('View:'.class_basename($page));
            $this->get($page::getUrl())->assertStatus($allowed ? 200 : 403);
            $checked++;
        }

        $this->assertGreaterThan(25, $checked);
    }

    private function viewOnlyUser(string ...$models): User
    {
        $permissions = collect($models)->flatMap(fn (string $model) => ["ViewAny:{$model}", "View:{$model}"])->all();
        Role::create(['name' => 'viewer', 'guard_name' => 'web'])->syncPermissions($permissions);

        return $this->userWithRole('viewer');
    }

    public function test_table_switches_need_the_edit_permission(): void
    {
        $faq = Faq::create(['question' => ['en' => 'Question?'], 'answer' => ['en' => 'Answer'], 'is_active' => true]);

        Livewire::actingAs($this->viewOnlyUser('Faq'))->test(ListFaqs::class)
            ->call('updateTableColumnState', 'is_active', (string) $faq->getKey(), false);
        $this->assertTrue($faq->fresh()->is_active);

        Livewire::actingAs($this->userWithRole('editor'))->test(ListFaqs::class)
            ->call('updateTableColumnState', 'is_active', (string) $faq->getKey(), false);
        $this->assertFalse($faq->fresh()->is_active);
    }

    public function test_undo_delete_needs_the_restore_permission(): void
    {
        $faq = Faq::create(['question' => ['en' => 'Question?'], 'answer' => ['en' => 'Answer']]);
        $faq->delete();

        Livewire::actingAs($this->viewOnlyUser('Faq'))->test(ListFaqs::class)->call('undoDelete', [$faq->getKey()]);
        $this->assertSoftDeleted($faq);

        Livewire::actingAs($this->userWithRole('editor'))->test(ListFaqs::class)->call('undoDelete', [$faq->getKey()]);
        $this->assertNotSoftDeleted($faq);
    }

    public function test_submission_actions_need_the_edit_permission(): void
    {
        $submission = FormSubmission::query()->create([
            'form' => 'contact', 'name' => 'Mona', 'email' => 'mona@example.com', 'phone' => '+201012345678',
            'services' => ['other'], 'message' => 'Hello', 'locale' => 'en', 'consent_at' => now(),
        ]);

        Livewire::actingAs($this->viewOnlyUser('FormSubmission'))->test(ListFormSubmissions::class)
            ->assertActionHidden(TestAction::make('star')->table($submission))
            ->assertActionHidden(TestAction::make('status')->table($submission))
            ->callAction(TestAction::make('mark_read')->table()->bulk(), ['records' => [$submission->getKey()]]);
        $this->assertFalse($submission->fresh()->is_starred);
        $this->assertSame('new', $submission->fresh()->status);

        Livewire::actingAs($this->userWithRole('sales'))->test(ListFormSubmissions::class)
            ->callAction(TestAction::make('star')->table($submission))
            ->assertHasNoActionErrors();
        $this->assertTrue($submission->fresh()->is_starred);
    }

    public function test_turning_a_404_into_a_redirect_needs_the_redirect_permission(): void
    {
        $log = NotFoundLog::create(['path' => 'lost-page', 'hits' => 1, 'last_seen_at' => now()]);
        $logsOnly = Role::create(['name' => 'logs only', 'guard_name' => 'web']);
        $logsOnly->syncPermissions(['ViewAny:NotFoundLog', 'View:NotFoundLog', 'Delete:NotFoundLog']);

        Livewire::actingAs($this->userWithRole('logs only'))->test(ManageNotFoundLogs::class)
            ->assertActionHidden(TestAction::make('redirect')->table($log));
        Livewire::actingAs($this->userWithRole('seo'))->test(ManageNotFoundLogs::class)
            ->assertActionVisible(TestAction::make('redirect')->table($log));
    }
}
