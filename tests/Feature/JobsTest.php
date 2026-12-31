<?php

namespace Tests\Feature;

use App\Filament\Resources\JobApplications\Pages\ViewJobApplication;
use App\Jobs\SendJobApplicationMail;
use App\Mail\JobApplicationReceived;
use App\Models\JobApplication;
use App\Models\Page;
use App\Models\User;
use App\Models\Vacancy;
use App\Settings\MailSettings;
use App\Support\Sitemap;
use Database\Seeders\JobsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Careers: /jobs, /jobs/{slug}, the application form with its CV, and the dashboard. */
class JobsTest extends TestCase
{
    use RefreshDatabase;

    private function job(array $attributes = []): Vacancy
    {
        return Vacancy::query()->create($attributes + [
            'slug' => 'designer',
            'title' => ['ar' => 'مصمم جرافيك', 'en' => 'Graphic Designer'],
            'summary' => ['ar' => 'تصميم هويات ومحتوى.', 'en' => 'Design identities and content.'],
            'requirements' => ['ar' => "خبرة سنتين.\nإتقان Illustrator.", 'en' => "Two years.\nIllustrator."],
            'department' => ['ar' => 'الإبداع', 'en' => 'Creative'],
            'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
            'country' => 'EG', 'employment_type' => 'full_time', 'work_mode' => 'hybrid', 'experience_years' => 2,
            'status' => 'published', 'published_at' => now()->subDay(), 'is_active' => true,
        ]);
    }

    private function cv(string $name = 'cv.pdf', int $kb = 120, string $mime = 'application/pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, $mime);
    }

    private function form(array $extra = []): array
    {
        return $extra + [
            'name' => 'Mona Ali', 'email' => 'mona@example.com', 'phone' => '+201012345678',
            'experience_years' => '3', 'linkedin_url' => 'https://www.linkedin.com/in/mona',
            'message' => 'I love branding.', 'cv' => $this->cv(), 'consent' => '1',
        ];
    }

    public function test_the_page_lists_open_positions_only_and_appears_in_the_menu(): void
    {
        $this->job();
        $this->job(['slug' => 'draft-role', 'title' => ['ar' => 'وظيفة مسودة', 'en' => 'Draft role'], 'status' => 'draft']);
        $this->job(['slug' => 'closed-role', 'title' => ['ar' => 'وظيفة مغلقة', 'en' => 'Closed role'], 'closes_at' => now()->subDay()->toDateString()]);

        $this->get('/ar/jobs')->assertOk()
            ->assertSee('مصمم جرافيك')->assertDontSee('وظيفة مسودة')->assertDontSee('وظيفة مغلقة')
            ->assertSee('href="'.url('/ar/jobs').'"', false);
        $this->get('/jobs')->assertOk()->assertSee('Graphic Designer')->assertSee('Cairo, Egypt');

        $this->get('/ar/jobs/designer')->assertOk()->assertSee('إتقان Illustrator.')->assertSee('سنتان على الأقل');
        $this->get('/ar/jobs/draft-role')->assertNotFound();
        $this->get('/ar/jobs/closed-role')->assertNotFound();
    }

    public function test_without_positions_the_page_still_takes_open_applications(): void
    {
        $this->get('/ar/jobs')->assertOk()
            ->assertSee(Page::byKey('jobs')->section('empty'))
            ->assertSee('name="cv"', false);
    }

    public function test_hiding_the_page_hides_it_from_the_site_and_the_menu(): void
    {
        $this->job();
        Page::query()->where('key', 'jobs')->update(['is_active' => false]);

        $this->get('/ar/jobs')->assertNotFound();
        $this->get('/ar/jobs/designer')->assertNotFound();
        $this->get('/ar')->assertOk()->assertDontSee('href="'.url('/ar/jobs').'"', false);
    }

    public function test_a_position_has_google_job_posting_data(): void
    {
        $this->job(['closes_at' => now()->addMonth()->toDateString()]);

        $html = $this->get('/jobs/designer')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);
        $items = collect($m[1])->map(fn ($j) => json_decode($j, true))->flatMap(fn ($d) => $d['@graph'] ?? [$d]);
        $posting = $items->firstWhere('@type', 'JobPosting');

        $this->assertNotNull($posting);
        $this->assertSame('Graphic Designer', $posting['title']);
        $this->assertSame('FULL_TIME', $posting['employmentType']);
        $this->assertSame('EG', $posting['jobLocation']['address']['addressCountry']);
        $this->assertSame(24, $posting['experienceRequirements']['monthsOfExperience']);
        $this->assertStringContainsString('<li>Illustrator.</li>', $posting['description']);
        $this->assertNotEmpty($posting['validThrough']);
        $this->assertTrue($posting['directApply']);
    }

    public function test_an_application_is_saved_with_its_cv_on_the_private_disk(): void
    {
        Storage::fake('local');
        Queue::fake();
        $job = $this->job();

        $this->post(route('en.jobs.apply'), $this->form(['vacancy' => 'designer']), ['Accept' => 'application/json'])->assertCreated();

        $application = JobApplication::sole();
        $this->assertSame($job->id, $application->vacancy_id);
        $this->assertSame('Graphic Designer', $application->vacancy_title);
        $this->assertSame('new', $application->status);
        $this->assertSame(3, $application->experience_years);
        $this->assertSame('cv.pdf', $application->cv_name);
        $this->assertStringEndsWith('.pdf', $application->cv_path);
        Storage::disk('local')->assertExists($application->cv_path);
        $this->assertFalse(Storage::disk('public')->exists($application->cv_path));
        Queue::assertPushed(SendJobApplicationMail::class, fn ($q) => $q->applicationId === $application->id);
    }

    public function test_open_applications_and_closed_positions_are_kept_as_general_applications(): void
    {
        Storage::fake('local');
        Queue::fake();
        $this->job(['closes_at' => now()->subDay()->toDateString()]);

        $this->post(route('ar.jobs.apply'), $this->form(['vacancy' => 'designer']), ['Accept' => 'application/json'])->assertCreated();
        $this->post(route('ar.jobs.apply'), $this->form(), ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(2, JobApplication::query()->whereNull('vacancy_id')->where('locale', 'ar')->count());
    }

    public function test_the_cv_must_be_a_pdf_or_word_file_of_up_to_5_mb(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Storage::fake('local');
        Queue::fake();

        foreach ([
            ['cv' => null],
            ['cv' => $this->cv('cv.exe', 10, 'application/x-msdownload')],
            ['cv' => $this->cv('cv.pdf', 6000)],
            ['linkedin_url' => 'not a link'],
            ['phone' => '(--- --- --)'],
            ['consent' => null],
        ] as $bad) {
            $this->post(route('en.jobs.apply'), array_filter($this->form($bad), fn ($v) => $v !== null), ['Accept' => 'application/json'])
                ->assertStatus(422);
        }
        $this->post(route('en.jobs.apply'), $this->form(['website' => 'spam']), ['Accept' => 'application/json'])->assertStatus(422);

        $this->assertSame(0, JobApplication::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_email_goes_to_the_recruitment_addresses_with_the_cv(): void
    {
        Storage::fake('local');
        Mail::fake();
        $settings = app(MailSettings::class);
        $settings->jobs_recipients = ['hr@example.com'];
        $settings->auto_reply_enabled = false;
        $settings->save();
        $path = UploadedFile::fake()->create('x.pdf', 20, 'application/pdf')->storeAs('job-applications', 'a.pdf', 'local');
        $application = JobApplication::create([
            'name' => 'Mona', 'email' => 'mona@example.com', 'phone' => '+201012345678', 'cv_path' => $path, 'cv_name' => 'Mona CV.pdf',
            'cv_size' => 20 * 1024, 'locale' => 'en', 'consent_at' => now(),
        ]);

        (new SendJobApplicationMail($application->id))->handle(app(MailSettings::class));

        Mail::assertSent(JobApplicationReceived::class, fn ($mail) => $mail->hasTo('hr@example.com') && count($mail->attachments()) === 1);
        $this->assertSame('sent', $application->refresh()->mail_status);
    }

    public function test_the_jobs_seeder_publishes_sales_and_social_media_and_keeps_dashboard_edits(): void
    {
        // the jobs migration left "social-media-specialist" as a draft example
        $this->assertSame('draft', Vacancy::query()->where('slug', 'social-media-specialist')->first()->status->value);

        $this->seed(JobsSeeder::class);

        $this->get('/ar/jobs')->assertOk()->assertSee('أخصائي مبيعات')->assertSee('أخصائي إدارة منصات التواصل الاجتماعي');
        $this->get('/jobs/sales-executive')->assertOk()->assertSee('Base salary + commission');
        $this->get('/ar/jobs/social-media-specialist')->assertOk()->assertSee('Meta Business Suite');

        Vacancy::query()->where('slug', 'sales-executive')->first()->update(['title' => ['ar' => 'مسؤول مبيعات', 'en' => 'Sales Officer']]);
        $this->seed(JobsSeeder::class);
        $this->assertSame('Sales Officer', Vacancy::query()->where('slug', 'sales-executive')->first()->getTranslation('title', 'en'));
        $this->assertSame(2, Vacancy::query()->whereIn('slug', ['sales-executive', 'social-media-specialist'])->count());
    }

    public function test_positions_are_in_the_sitemap(): void
    {
        $this->job();
        Sitemap::flush();

        $this->assertStringContainsString(url('jobs/designer'), Sitemap::part('jobs'));
        $this->assertStringContainsString(url('jobs'), Sitemap::part('pages'));
        $this->assertStringContainsString('sitemap-jobs.xml', Sitemap::index());
    }

    public function test_the_dashboard_lists_positions_and_applications_and_downloads_the_cv(): void
    {
        Storage::fake('local');
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);
        $job = $this->job();
        $path = UploadedFile::fake()->create('x.pdf', 20, 'application/pdf')->storeAs('job-applications', 'b.pdf', 'local');
        $application = JobApplication::create([
            'vacancy_id' => $job->id, 'vacancy_title' => 'Graphic Designer', 'name' => 'Mona', 'email' => 'mona@example.com',
            'phone' => '+201012345678', 'cv_path' => $path, 'cv_name' => 'Mona CV.pdf', 'cv_size' => 20480, 'locale' => 'en', 'consent_at' => now(),
        ]);

        foreach (['/admin/vacancies', '/admin/vacancies/create', "/admin/vacancies/{$job->id}/edit", "/admin/vacancies/{$job->id}/history",
            '/admin/job-applications', "/admin/job-applications/{$application->id}", "/admin/job-applications/{$application->id}/edit"] as $path) {
            $this->assertSame(200, $this->get($path)->getStatusCode(), $path);
        }
        $this->assertSame('reviewing', $application->refresh()->status, 'opening a new application marks it as reviewed');

        Livewire::test(ViewJobApplication::class, ['record' => $application->id])
            ->callAction('cv')
            ->assertFileDownloaded('Mona CV.pdf');
    }

    public function test_a_phone_typed_on_an_arabic_keyboard_counts(): void
    {
        Storage::fake('local');
        Queue::fake();

        $this->post(route('ar.jobs.apply'), $this->form(['phone' => '٠١٠١٢٣٤٥٦٧٨']), ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame('01012345678', JobApplication::sole()->phone);
    }
}
