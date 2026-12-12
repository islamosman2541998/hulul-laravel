<?php

namespace Tests\Feature;

use App\Filament\Widgets\SubmissionServicesChart;
use App\Jobs\SendSubmissionMail;
use App\Mail\SubmissionReceived;
use App\Models\FormSubmission;
use App\Models\Service;
use App\Models\User;
use App\Settings\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FormSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_submission_is_saved_before_mail_is_queued(): void
    {
        Queue::fake();

        $this->postJson(route('en.contact.submit'), [
            'name' => 'Mona', 'email' => 'mona@example.com', 'phone' => '+201012345678',
            'service' => 'other', 'message' => 'I need a website.', 'consent' => '1',
        ])->assertCreated();

        $submission = FormSubmission::sole();
        $this->assertSame('contact', $submission->form);
        $this->assertSame('new', $submission->status);
        $this->assertNotNull($submission->consent_at);
        Queue::assertPushed(SendSubmissionMail::class, fn ($job) => $job->submissionId === $submission->id);
    }

    public function test_start_project_submission_saves_selected_services(): void
    {
        Queue::fake();
        Service::query()->create(['slug' => 'branding', 'name' => ['ar' => 'هوية', 'en' => 'Branding']]);

        $this->postJson(route('ar.start.submit'), [
            'name' => 'منى', 'email' => 'mona@example.com', 'phone' => '+201012345678',
            'company' => 'شركة', 'sector' => 'تجارة', 'services' => ['branding'],
            'details' => 'نحتاج هوية جديدة.', 'consent' => '1',
        ])->assertCreated();

        $submission = FormSubmission::sole();
        $this->assertSame('start_project', $submission->form);
        $this->assertSame(['branding'], $submission->services);
        $this->assertSame('ar', $submission->locale);
    }

    public function test_missing_consent_and_honeypot_do_not_create_submissions(): void
    {
        Queue::fake();
        $data = [
            'name' => 'Mona', 'email' => 'mona@example.com', 'phone' => '+201012345678',
            'service' => 'other', 'message' => 'Hello',
        ];

        $this->postJson(route('en.contact.submit'), $data)->assertUnprocessable();
        $this->postJson(route('en.contact.submit'), $data + ['consent' => '1', 'website' => 'bot.example'])->assertUnprocessable();

        $this->assertDatabaseCount('form_submissions', 0);
        Queue::assertNothingPushed();
    }

    public function test_mail_uses_configured_recipients_and_reply_to_visitor(): void
    {
        Mail::fake();
        Role::findOrCreate('super_admin', 'web');
        Role::findOrCreate('editor', 'web');
        $settings = app(MailSettings::class);
        $settings->contact_recipients = ['team@example.com'];
        $settings->save();
        $submission = FormSubmission::query()->create([
            'form' => 'contact', 'name' => 'Mona', 'email' => 'mona@example.com',
            'phone' => '+201012345678', 'services' => ['other'], 'message' => 'Hello',
            'locale' => 'en', 'consent_at' => now(),
        ]);

        (new SendSubmissionMail($submission->id))->handle($settings);

        Mail::assertSent(SubmissionReceived::class, fn ($mail) => $mail->hasTo('team@example.com') && $mail->envelope()->replyTo[0]->address === 'mona@example.com');
        $this->assertSame('sent', $submission->fresh()->mail_status);
    }

    public function test_editor_can_open_submission_in_dashboard(): void
    {
        Role::findOrCreate('editor', 'web');
        $user = User::factory()->create();
        $user->assignRole('editor');
        $submission = FormSubmission::query()->create([
            'form' => 'contact', 'name' => 'Mona', 'email' => 'mona@example.com',
            'phone' => '+201012345678', 'services' => ['other'], 'message' => 'Hello',
            'locale' => 'en', 'consent_at' => now(),
        ]);

        $this->actingAs($user)->get('/admin/form-submissions/'.$submission->id)->assertOk();
        $this->assertSame('read', $submission->fresh()->status);
        $this->get('/admin/form-submissions')->assertOk();
        $this->get('/admin/profile')->assertOk();
        $this->get('/admin/manage-mail')->assertOk();
        $this->get('/admin')->assertOk();
        Livewire::actingAs($user)->test(SubmissionServicesChart::class)->assertOk();
    }
}
