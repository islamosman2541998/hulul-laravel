<?php

namespace Tests\Feature;

use App\Filament\Widgets\SubmissionServicesChart;
use App\Jobs\SendSubmissionMail;
use App\Mail\SubmissionReceived;
use App\Models\FormSubmission;
use App\Models\Page;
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

    public function test_start_project_uses_the_contact_form_and_is_saved_as_its_own_form(): void
    {
        Queue::fake();
        Service::query()->create(['slug' => 'branding', 'name' => ['ar' => 'هوية', 'en' => 'Branding']]);

        Page::query()->create(['key' => 'start', 'title' => ['ar' => 'ابدأ مشروعك', 'en' => 'Start a project'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);

        $page = $this->get('/ar/start-project')->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('ar.start.submit').'"', $page);
        $this->assertStringContainsString('data-form-name="start_project"', $page);
        foreach (['name="name"', 'name="company"', 'name="email"', 'name="phone"', 'name="service"', 'name="message"'] as $input) {
            $this->assertStringContainsString($input, $page);
        }
        $this->assertStringNotContainsString('name="sector"', $page);
        $this->assertStringNotContainsString('data-stepper', $page);

        $this->postJson(route('ar.start.submit'), [
            'name' => 'منى', 'email' => 'mona@example.com', 'phone' => '+201012345678',
            'company' => 'شركة', 'service' => 'branding', 'message' => 'نحتاج هوية جديدة.', 'consent' => '1',
        ])->assertCreated();
        // only the name and the phone are required
        $this->postJson(route('ar.start.submit'), ['email' => '', 'consent' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'phone'])->assertJsonMissingValidationErrors(['email', 'service', 'message']);
        $this->postJson(route('ar.start.submit'), ['name' => 'سامي', 'phone' => '+201012345679', 'consent' => '1'])->assertCreated();
        $bare = FormSubmission::query()->where('name', 'سامي')->sole();
        $this->assertSame('', (string) $bare->email);
        $this->assertSame('', (string) $bare->message);
        $this->assertSame([], $bare->services);
        $bare->forceDelete();

        $submission = FormSubmission::sole();
        $this->assertSame('start_project', $submission->form);
        $this->assertSame(['branding'], $submission->services);
        $this->assertSame('نحتاج هوية جديدة.', $submission->message);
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

    public function test_default_recipients_are_both_site_emails(): void
    {
        $settings = app(MailSettings::class);

        $this->assertSame(['info@hululeg.com', 'info@hololnet.com'], $settings->contact_recipients);
        $this->assertSame(['info@hululeg.com', 'info@hololnet.com'], $settings->start_recipients);
    }

    public function test_each_recipient_gets_a_separate_copy(): void
    {
        Mail::fake();
        Role::findOrCreate('super_admin', 'web');
        Role::findOrCreate('editor', 'web');
        $settings = app(MailSettings::class);
        $settings->start_recipients = ['egypt@example.com', 'saudi@example.com'];
        $settings->save();
        $submission = FormSubmission::query()->create([
            'form' => 'start_project', 'name' => 'Omar', 'email' => 'omar@example.com',
            'phone' => '+966500000000', 'company' => 'Omar Co', 'sector' => 'Retail',
            'services' => ['branding'], 'message' => 'New brand', 'locale' => 'ar', 'consent_at' => now(),
        ]);

        (new SendSubmissionMail($submission->id))->handle($settings);

        Mail::assertSentCount(2);
        Mail::assertSent(SubmissionReceived::class, fn ($mail) => $mail->hasTo('egypt@example.com') && ! $mail->hasTo('saudi@example.com'));
        Mail::assertSent(SubmissionReceived::class, fn ($mail) => $mail->hasTo('saudi@example.com') && ! $mail->hasTo('egypt@example.com'));
        $this->assertSame('sent', $submission->fresh()->mail_status);
    }

    public function test_one_bad_address_does_not_block_the_other(): void
    {
        Role::findOrCreate('super_admin', 'web');
        Role::findOrCreate('editor', 'web');
        $settings = app(MailSettings::class);
        $settings->contact_recipients = ['good@example.com', 'bad@example.com'];
        $settings->save();
        $submission = FormSubmission::query()->create([
            'form' => 'contact', 'name' => 'Mona', 'email' => 'mona@example.com',
            'phone' => '+201012345678', 'services' => ['other'], 'message' => 'Hello',
            'locale' => 'en', 'consent_at' => now(),
        ]);
        $delivered = [];
        Mail::shouldReceive('to')->andReturnUsing(function ($email) use (&$delivered) {
            return new class($email, $delivered)
            {
                public function __construct(private string $email, private array &$delivered) {}

                public function send($mail): void
                {
                    if ($this->email === 'bad@example.com') {
                        throw new \RuntimeException('550 mailbox unavailable');
                    }
                    $this->delivered[] = $this->email;
                }
            };
        });

        (new SendSubmissionMail($submission->id))->handle($settings);

        $this->assertSame(['good@example.com'], $delivered);
        $this->assertSame('sent', $submission->fresh()->mail_status);
        $this->assertStringContainsString('bad@example.com', $submission->fresh()->mail_error);
    }

    public function test_sales_can_open_submission_in_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('sales');
        $submission = FormSubmission::query()->create([
            'form' => 'contact', 'name' => 'Mona', 'email' => 'mona@example.com',
            'phone' => '+201012345678', 'services' => ['other'], 'message' => 'Hello',
            'locale' => 'en', 'consent_at' => now(),
        ]);

        $this->actingAs($user)->get('/admin/form-submissions/'.$submission->id)->assertOk();
        $this->assertSame('read', $submission->fresh()->status);
        $this->get('/admin/form-submissions')->assertOk();
        $this->get('/admin/profile')->assertOk();
        $this->get('/admin/manage-mail')->assertForbidden();
        $this->get('/admin')->assertOk();
        Livewire::actingAs($user)->test(SubmissionServicesChart::class)->assertOk();
    }

    public function test_forms_work_in_production_without_turnstile_keys(): void
    {
        Queue::fake();
        config(['services.turnstile.secret' => null]);
        $this->app['env'] = 'production';
        $this->withSession(['_token' => 'tok']); // CSRF is checked outside the testing environment

        $this->postJson(route('en.contact.submit'), ['_token' => 'tok', 'name' => 'Prod', 'phone' => '+201012345678', 'consent' => '1'])->assertCreated();
        // the honeypot still stops bots
        $this->postJson(route('en.contact.submit'), ['_token' => 'tok', 'name' => 'Bot', 'phone' => '+201012345678', 'consent' => '1', 'website' => 'x'])->assertStatus(422);
        $this->assertSame(1, FormSubmission::query()->count());
    }

    public function test_a_phone_typed_on_an_arabic_keyboard_counts_and_a_phone_needs_8_digits(): void
    {
        Queue::fake();

        $this->postJson(route('ar.contact.submit'), ['name' => 'منى', 'phone' => '(--- --- --)', 'consent' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->postJson(route('ar.contact.submit'), ['name' => 'منى', 'phone' => '+٢٠ ١٠١ ٢٣٤ ٥٦٧٨', 'consent' => '1'])->assertCreated();
        $this->postJson(route('ar.start.submit'), ['name' => 'سامي', 'phone' => '۰۵۰۰۰۰۰۰۰۰', 'consent' => '1'])->assertCreated();

        $this->assertSame(['+20 101 234 5678', '0500000000'], FormSubmission::query()->orderBy('id')->pluck('phone')->all());
    }
}
