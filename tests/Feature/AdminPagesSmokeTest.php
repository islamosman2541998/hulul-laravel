<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FormSubmission;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_authenticate_and_invalid_credentials_return_error(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create([
            'email' => 'admin@hulul.test',
            'password' => 'secret-pass-123',
        ]);
        $user->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'secret-pass-123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(Filament::getUrl());

        $this->assertAuthenticatedAs($user);
    }

    public function test_super_admin_can_open_dashboard_lists_forms_and_settings(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $paths = [
            '/admin', '/admin/profile',
            '/admin/branches', '/admin/branches/create',
            '/admin/categories', '/admin/categories/create',
            '/admin/faqs', '/admin/faqs/create',
            '/admin/form-submissions', '/admin/not-found-logs',
            '/admin/pages', '/admin/partners', '/admin/partners/create',
            '/admin/posts', '/admin/posts/create',
            '/admin/projects', '/admin/projects/create',
            '/admin/redirects', '/admin/services', '/admin/services/create',
            '/admin/testimonials', '/admin/testimonials/create',
            '/admin/manage-branding', '/admin/manage-general', '/admin/manage-hero',
            '/admin/manage-home', '/admin/manage-login-settings', '/admin/manage-mail',
            '/admin/manage-mascots', '/admin/manage-scripts', '/admin/manage-seo',
            '/admin/manage-social', '/admin/manage-tracking',
        ];

        foreach ($paths as $path) {
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
    }

    public function test_super_admin_can_open_record_pages(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        $records = [
            'branches' => Branch::create(['key' => 'test', 'name' => ['en' => 'Test branch']]),
            'categories' => Category::create(['slug' => 'test', 'name' => ['en' => 'Test category']]),
            'faqs' => Faq::create(['question' => ['en' => 'Test question?']]),
            'pages' => Page::create(['key' => 'about', 'title' => ['en' => 'Test page']]),
            'partners' => Partner::create(['name' => 'Test partner']),
            'posts' => Post::create(['slug' => 'test', 'title' => ['en' => 'Test post']]),
            'projects' => Project::create(['slug' => 'test', 'title' => ['en' => 'Test project']]),
            'services' => Service::create(['slug' => 'test', 'name' => ['en' => 'Test service']]),
            'testimonials' => Testimonial::create(['client_name' => ['en' => 'Test client']]),
        ];

        foreach ($records as $resource => $record) {
            foreach (['edit', 'history'] as $page) {
                $path = "/admin/{$resource}/{$record->getKey()}/{$page}";
                $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
            }
        }

        $submission = FormSubmission::create([
            'form' => 'contact',
            'name' => 'Test client',
            'email' => 'client@example.com',
            'phone' => '123456789',
            'message' => 'Test message',
            'locale' => 'en',
            'consent_at' => now(),
        ]);

        foreach (["/admin/form-submissions/{$submission->getKey()}", "/admin/form-submissions/{$submission->getKey()}/edit"] as $path) {
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
    }
}
