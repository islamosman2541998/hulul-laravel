<?php

namespace App\Mail;

use App\Models\FormSubmission;
use App\Settings\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SubmissionReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public FormSubmission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(MailSettings::class)->sender_name),
            replyTo: filled($this->submission->email) ? [new Address($this->submission->email, $this->submission->name)] : [],
            subject: trans('front_forms.mail_subject', ['name' => $this->submission->name], $this->submission->locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.submission-received',
            with: ['adminUrl' => url(config('hulul.admin_path').'/form-submissions/'.$this->submission->id)],
        );
    }
}
