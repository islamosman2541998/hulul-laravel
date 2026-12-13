<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageLoginSettings;
use App\Filament\Pages\Settings\ManageBranding;
use App\Filament\Pages\Settings\ManageGeneral;
use App\Filament\Pages\Settings\ManageHero;
use App\Filament\Pages\Settings\ManageHome;
use App\Filament\Pages\Settings\ManageMail;
use App\Filament\Pages\Settings\ManageMascots;
use App\Filament\Pages\Settings\ManageScripts;
use App\Filament\Pages\Settings\ManageSeo;
use App\Filament\Pages\Settings\ManageSocial;
use App\Filament\Pages\Settings\ManageTracking;
use App\Filament\Resources\Branches\Pages\BranchHistory;
use App\Filament\Resources\Branches\Pages\CreateBranch;
use App\Filament\Resources\Branches\Pages\EditBranch;
use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Filament\Resources\NotFoundLogs\Pages\ManageNotFoundLogs;
use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Jobs\SendSubmissionMail;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FormSubmission;
use App\Models\NotFoundLog;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\MailSettings;
use App\Settings\TrackingSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_row_buttons_change_status_and_retry_failed_mail(): void
    {
        $user = $this->admin();
        Queue::fake();
        $submission = $this->submission(['mail_status' => 'failed', 'mail_error' => 'Temporary error']);

        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->callAction(TestAction::make('star')->table($submission))
            ->assertHasNoActionErrors();
        $this->assertTrue($submission->fresh()->is_starred);

        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->callAction(TestAction::make('status')->table($submission), data: ['status' => 'replied'])
            ->assertHasNoActionErrors();
        $this->assertSame('replied', $submission->fresh()->status);

        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->callAction(TestAction::make('resend')->table($submission))
            ->assertHasNoActionErrors();
        $this->assertSame('pending', $submission->fresh()->mail_status);
        $this->assertNull($submission->fresh()->mail_error);
        Queue::assertPushed(SendSubmissionMail::class, fn (SendSubmissionMail $job) => $job->submissionId === $submission->id);
    }

    public function test_submission_bulk_buttons_and_view_button_update_read_state(): void
    {
        $user = $this->admin();
        $submission = $this->submission();

        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->selectTableRecords([$submission->id])
            ->callAction(TestAction::make('mark_read')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertSame('read', $submission->fresh()->status);
        $this->assertSame($user->id, $submission->fresh()->read_by);

        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->selectTableRecords([$submission->id])
            ->callAction(TestAction::make('mark_unread')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertSame('new', $submission->fresh()->status);
        $this->assertNull($submission->fresh()->read_at);

        Livewire::actingAs($user)->test(ViewFormSubmission::class, ['record' => $submission->id])->assertOk();
        $this->assertSame('read', $submission->fresh()->status);

        Livewire::actingAs($user)->test(ListFormSubmissions::class)
            ->selectTableRecords([$submission->id])
            ->callAction(TestAction::make('archive')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertSame('closed', $submission->fresh()->status);
    }

    public function test_shared_bulk_buttons_activate_deactivate_delete_and_restore_content(): void
    {
        $user = $this->admin();
        $branch = Branch::create(['key' => 'office', 'name' => ['ar' => 'مكتب', 'en' => 'Office']]);

        Livewire::actingAs($user)->test(ListBranches::class)
            ->selectTableRecords([$branch->id])
            ->callAction(TestAction::make('deactivate')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertFalse((bool) $branch->fresh()->is_active);

        Livewire::actingAs($user)->test(ListBranches::class)
            ->selectTableRecords([$branch->id])
            ->callAction(TestAction::make('activate')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertTrue((bool) $branch->fresh()->is_active);

        Livewire::actingAs($user)->test(ListBranches::class)
            ->selectTableRecords([$branch->id])
            ->callAction(TestAction::make('delete')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertNotNull($branch->fresh()->deleted_at);

        Livewire::actingAs($user)->test(ListBranches::class)
            ->call('undoDelete', [$branch->id])
            ->assertHasNoErrors();
        $this->assertNull($branch->fresh()->deleted_at);
    }

    public function test_branch_create_save_and_history_restore_buttons_persist_changes(): void
    {
        $user = $this->admin();

        Livewire::actingAs($user)->test(CreateBranch::class)
            ->fillForm([
                'name' => ['ar' => 'مكتب القاهرة', 'en' => 'Cairo office'],
                'key' => 'cairo',
                'phones' => [['phone' => '+201012345678']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $branch = Branch::sole();
        $this->assertSame('Cairo office', $branch->getTranslation('name', 'en'));

        Livewire::actingAs($user)->test(EditBranch::class, ['record' => $branch->id])
            ->fillForm(['name' => ['ar' => 'مكتب الجيزة', 'en' => 'Giza office']])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Giza office', $branch->fresh()->getTranslation('name', 'en'));

        $originalVersion = Activity::query()->where('subject_type', $branch->getMorphClass())
            ->where('subject_id', $branch->id)->oldest('id')->firstOrFail();
        Livewire::actingAs($user)->test(BranchHistory::class, ['record' => $branch->id])
            ->callAction(TestAction::make('restore')->table($originalVersion))
            ->assertHasNoActionErrors();
        $this->assertSame('Cairo office', $branch->fresh()->getTranslation('name', 'en'));
    }

    public function test_export_button_downloads_excel(): void
    {
        $user = $this->admin();
        Branch::create(['key' => 'office', 'name' => ['ar' => 'مكتب', 'en' => 'Office']]);

        Livewire::actingAs($user)->test(ListBranches::class)
            ->callAction('excelAll', data: ['columns' => ['name', 'email'], 'locale' => 'en'])
            ->assertHasNoActionErrors()
            ->assertFileDownloaded();
    }

    public function test_tracking_save_and_test_mail_buttons_work(): void
    {
        $user = $this->admin();
        Event::fake([MessageSent::class]);

        Livewire::actingAs($user)->test(ManageTracking::class)
            ->fillForm(['cookie_banner_enabled' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertFalse(app(TrackingSettings::class)->cookie_banner_enabled);

        Livewire::actingAs($user)->test(ManageMail::class)
            ->callAction('test_mail')
            ->assertHasNoActionErrors();
        Event::assertDispatched(MessageSent::class);
    }

    public function test_recipients_set_from_dashboard_receive_test_and_form_mail(): void
    {
        $user = $this->admin();

        Livewire::actingAs($user)->test(ManageMail::class)
            ->assertFormSet(['contact_recipients' => ['info@hululeg.com', 'info@hololnet.com']])
            ->fillForm([
                'contact_recipients' => ['info@hululeg.com', 'sales@example.com'],
                'start_recipients' => ['projects@example.com'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['info@hululeg.com', 'sales@example.com'], app(MailSettings::class)->contact_recipients);

        Livewire::actingAs($user)->test(ManageMail::class)
            ->fillForm(['contact_recipients' => ['not-an-email']])
            ->call('save')
            ->assertHasFormErrors();

        $sentTo = [];
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$sentTo): void {
            foreach ($event->message->getTo() as $address) {
                $sentTo[] = $address->getAddress();
            }
        });
        Livewire::actingAs($user)->test(ManageMail::class)
            ->callAction('test_mail')
            ->assertHasNoActionErrors();
        $this->assertSame(['info@hululeg.com', 'sales@example.com', 'projects@example.com'], $sentTo);

        Role::findOrCreate('editor', 'web');
        $sentTo = [];
        $submission = FormSubmission::query()->create([
            'form' => 'start_project', 'name' => 'Omar', 'email' => 'omar@example.com', 'phone' => '+966500000000',
            'company' => 'Omar Co', 'sector' => 'Retail', 'services' => ['branding'], 'message' => 'Brand',
            'locale' => 'ar', 'consent_at' => now(),
        ]);
        (new SendSubmissionMail($submission->id))->handle(app(MailSettings::class));
        $this->assertSame(['projects@example.com'], $sentTo);
    }

    public function test_every_settings_page_accepts_its_current_values_when_saved(): void
    {
        $user = $this->admin();

        foreach ([
            ManageBranding::class,
            ManageGeneral::class,
            ManageHero::class,
            ManageHome::class,
            ManageLoginSettings::class,
            ManageMail::class,
            ManageMascots::class,
            ManageScripts::class,
            ManageSeo::class,
            ManageSocial::class,
            ManageTracking::class,
        ] as $page) {
            Livewire::actingAs($user)->test($page)
                ->call('save')
                ->assertHasNoFormErrors();
        }
    }

    public function test_redirect_and_404_log_buttons_create_working_redirects(): void
    {
        $user = $this->admin();

        Livewire::actingAs($user)->test(ManageRedirects::class)
            ->callAction('create', data: [
                'from_path' => '/old-page/',
                'to_path' => '/about',
                'status' => 301,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();
        $redirect = Redirect::query()->where('from_path', 'old-page')->firstOrFail();
        $this->get('/old-page')->assertRedirect('/about');

        Livewire::actingAs($user)->test(ManageRedirects::class)
            ->callAction(TestAction::make('edit')->table($redirect), data: [
                'from_path' => 'old-page',
                'to_path' => '/contact',
                'status' => 302,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();
        $this->assertSame('contact', $redirect->fresh()->to_path);
        $this->assertSame(302, $redirect->fresh()->status);

        $log = NotFoundLog::create(['path' => 'lost-page', 'hits' => 1, 'last_seen_at' => now()]);
        Livewire::actingAs($user)->test(ManageNotFoundLogs::class)
            ->callAction(TestAction::make('redirect')->table($log), data: [
                'to_path' => 'about',
                'status' => 301,
            ])
            ->assertHasNoActionErrors();
        $this->assertModelMissing($log);
        $this->assertDatabaseHas('redirects', ['from_path' => 'lost-page', 'to_path' => 'about']);
    }

    public function test_project_create_and_publish_buttons_require_media(): void
    {
        $user = $this->admin();

        Livewire::actingAs($user)->test(CreateProject::class)
            ->fillForm([
                'title' => ['ar' => 'عمل تجريبي', 'en' => 'Test work'],
                'slug' => 'test-work',
                'type' => 'design',
                'status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $project = Project::sole();
        $this->assertSame('draft', $project->status->value);

        Livewire::actingAs($user)->test(EditProject::class, ['record' => $project->id])
            ->fillForm(['status' => 'published'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('draft', $project->fresh()->status->value);
    }

    public function test_content_create_buttons_save_categories_faqs_services_posts_and_testimonials(): void
    {
        $user = $this->admin();

        foreach ([
            [CreateCategory::class, Category::class, [
                'name' => ['ar' => 'فئة تجريبية', 'en' => 'Test category'], 'slug' => 'test-category',
            ]],
            [CreateFaq::class, Faq::class, [
                'question' => ['ar' => 'سؤال تجريبي؟', 'en' => 'Test question?'],
                'answer' => ['ar' => 'إجابة تجريبية', 'en' => 'Test answer'],
            ]],
            [CreateService::class, Service::class, [
                'name' => ['ar' => 'خدمة تجريبية', 'en' => 'Test service'],
                'short' => ['ar' => 'وصف قصير', 'en' => 'Short description'],
                'slug' => 'test-service', 'work_category' => 'digital',
            ]],
            [CreatePost::class, Post::class, [
                'title' => ['ar' => 'مقال تجريبي', 'en' => 'Test post'],
                'body' => ['ar' => '<p>محتوى تجريبي</p>', 'en' => '<p>Test content</p>'],
                'slug' => 'test-post',
            ]],
            [CreateTestimonial::class, Testimonial::class, [
                'client_name' => ['ar' => 'عميل تجريبي', 'en' => 'Test client'],
                'quote' => ['ar' => 'رأي تجريبي', 'en' => 'Test quote'],
            ]],
        ] as [$page, $model, $form]) {
            Livewire::actingAs($user)->test($page)
                ->fillForm($form)
                ->call('create')
                ->assertHasNoFormErrors();
            $this->assertSame(1, $model::count(), $page);
        }
    }

    public function test_partner_create_button_saves_uploaded_logo(): void
    {
        $user = $this->admin();
        Storage::fake('public');

        Livewire::actingAs($user)->test(CreatePartner::class)
            ->fillForm([
                'name' => 'Test partner',
                'marquee_row' => 'both',
                'logo' => [UploadedFile::fake()->image('logo.png')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $partner = Partner::sole();
        $this->assertSame('Test partner', $partner->name);
        $this->assertCount(1, $partner->getMedia('logo'));
    }

    public function test_content_table_search_filter_feature_and_toggle_controls(): void
    {
        $user = $this->admin();
        $alpha = Partner::create(['name' => 'Alpha', 'is_active' => true]);
        $beta = Partner::create(['name' => 'Beta', 'is_active' => false]);

        Livewire::actingAs($user)->test(ListPartners::class)
            ->searchTable('Alpha')
            ->assertCanSeeTableRecords([$alpha])
            ->assertCanNotSeeTableRecords([$beta]);

        Livewire::actingAs($user)->test(ListPartners::class)
            ->searchTable('')
            ->filterTable('is_active', false)
            ->assertCanSeeTableRecords([$beta])
            ->assertCanNotSeeTableRecords([$alpha]);

        Livewire::actingAs($user)->test(ListPartners::class)
            ->removeTableFilters()
            ->selectTableRecords([$alpha->id])
            ->callAction(TestAction::make('feature')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertTrue((bool) $alpha->fresh()->is_featured);

        Livewire::actingAs($user)->test(ListPartners::class)
            ->selectTableRecords([$alpha->id])
            ->callAction(TestAction::make('unfeature')->table()->bulk())
            ->assertHasNoActionErrors();
        $this->assertFalse((bool) $alpha->fresh()->is_featured);

        Livewire::actingAs($user)->test(ListPartners::class)
            ->call('updateTableColumnState', 'is_active', (string) $alpha->id, false)
            ->assertHasNoErrors();
        $this->assertFalse((bool) $alpha->fresh()->is_active);
    }

    public function test_service_table_displays_original_mascot_when_seeded_upload_is_missing(): void
    {
        $user = $this->admin();
        $service = Service::create([
            'slug' => 'strategy',
            'name' => ['ar' => 'الاستراتيجية', 'en' => 'Strategy'],
        ]);
        $service->media()->create([
            'collection_name' => 'mascot',
            'name' => 'missing-mascot',
            'file_name' => 'missing-mascot.png',
            'mime_type' => 'image/png',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        Livewire::actingAs($user)->test(ListServices::class)
            ->assertSee('/assets/img/mascots/presentation.png', false)
            ->assertDontSee('/storage/'.$service->getFirstMedia('mascot')->id.'/missing-mascot.png', false);
    }

    public function test_dashboard_language_button_saves_user_choice(): void
    {
        $user = $this->admin();

        $this->actingAs($user)
            ->from('/admin')
            ->get('/admin/locale/en')
            ->assertRedirect('/admin');

        $this->assertSame('en', $user->fresh()->locale);
        $this->get('/admin')->assertOk();
    }

    private function admin(): User
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $user;
    }

    private function submission(array $attributes = []): FormSubmission
    {
        return FormSubmission::create($attributes + [
            'form' => 'contact',
            'name' => 'Test client',
            'email' => 'client@example.com',
            'phone' => '+201012345678',
            'message' => 'Hello',
            'locale' => 'en',
            'consent_at' => now(),
        ]);
    }
}
