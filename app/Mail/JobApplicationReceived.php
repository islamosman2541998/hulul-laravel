<?php

namespace App\Mail;

use App\Models\JobApplication;
use App\Settings\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JobApplicationReceived extends Mailable
{
    use Queueable, SerializesModels;

    /** CVs up to this size travel with the email; bigger ones stay in the dashboard. */
    private const ATTACH_MAX_BYTES = 8 * 1024 * 1024;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(MailSettings::class)->sender_name),
            replyTo: [new Address($this->application->email, $this->application->name)],
            subject: trans('jobs.mail_subject', ['name' => $this->application->name, 'position' => $this->application->positionLabel('ar')], 'ar'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.job-application-received',
            with: [
                'attached' => $this->attachesCv(),
                'adminUrl' => url(config('hulul.admin_path').'/job-applications/'.$this->application->id),
            ],
        );
    }

    public function attachments(): array
    {
        return $this->attachesCv()
            ? [Attachment::fromStorageDisk(JobApplication::DISK, $this->application->cv_path)->as($this->application->cv_name)]
            : [];
    }

    private function attachesCv(): bool
    {
        return $this->application->hasCv() && $this->application->cv_size <= self::ATTACH_MAX_BYTES;
    }
}
