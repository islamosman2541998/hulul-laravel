<?php

namespace App\Mail;

use App\Models\JobApplication;
use App\Settings\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "We received your application", in the language the applicant used. */
class JobApplicationAcknowledgement extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public JobApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(MailSettings::class)->sender_name),
            subject: trans('jobs.ack_subject', [], $this->application->locale),
        );
    }

    public function content(): Content
    {
        $locale = $this->application->locale;

        return new Content(
            markdown: 'mail.submission-acknowledgement',
            with: [
                'subjectLine' => trans('jobs.ack_subject', [], $locale),
                'bodyText' => trans('jobs.ack_body', ['name' => $this->application->name, 'position' => $this->application->positionLabel($locale)], $locale),
            ],
        );
    }
}
