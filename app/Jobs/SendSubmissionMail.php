<?php

namespace App\Jobs;

use App\Mail\SubmissionAcknowledgement;
use App\Mail\SubmissionReceived;
use App\Models\FormSubmission;
use App\Models\User;
use App\Settings\MailSettings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendSubmissionMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $submissionId) {}

    public function handle(MailSettings $settings): void
    {
        $submission = FormSubmission::query()->findOrFail($this->submissionId);
        $recipients = $submission->form === 'contact' ? $settings->contact_recipients : $settings->start_recipients;
        $recipients = array_values(array_filter($recipients, fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)));
        if ($recipients === []) {
            throw new RuntimeException('No valid recipient addresses are configured for this form.');
        }

        // One message per address, so a rejected address never blocks the others.
        $failed = [];
        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new SubmissionReceived($submission));
            } catch (Throwable $e) {
                report($e);
                $failed[$email] = $e->getMessage();
            }
        }
        if (count($failed) === count($recipients)) {
            throw new RuntimeException(collect($failed)->map(fn ($error, $email) => "$email: $error")->implode("\n"));
        }
        $submission->update([
            'mail_status' => 'sent',
            'mail_error' => $failed ? collect($failed)->map(fn ($error, $email) => "$email: $error")->implode("\n") : null,
        ]);

        User::query()->permittedTo('ViewAny:FormSubmission')->where('notify_email', true)->get()
            ->each(function (User $user) use ($submission, $recipients): void {
                if (in_array($user->email, $recipients, true)) {
                    return;
                }
                try {
                    Mail::to($user->email)->send(new SubmissionReceived($submission));
                } catch (Throwable $e) {
                    report($e);
                }
            });

        // the visitor's email is optional: no address, no automatic reply
        if ($settings->auto_reply_enabled && filled($submission->email)) {
            try {
                Mail::to($submission->email)->queue(new SubmissionAcknowledgement(
                    $submission,
                    $settings->auto_reply_subject[$submission->locale] ?? $settings->auto_reply_subject['ar'],
                    $settings->auto_reply_body[$submission->locale] ?? $settings->auto_reply_body['ar'],
                ));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        FormSubmission::query()->whereKey($this->submissionId)->update([
            'mail_status' => 'failed',
            'mail_error' => $exception?->getMessage(),
        ]);

        User::query()->role('super_admin')->where('notify_database', true)->get()
            ->each(function (User $user): void {
                Notification::make()->danger()->title(__('submissions.mail_failed'))
                    ->actions([Action::make('view')->label(__('submissions.open'))
                        ->url(url(config('hulul.admin_path').'/form-submissions/'.$this->submissionId))->markAsRead()])
                    ->sendToDatabase($user);
            });
    }
}
