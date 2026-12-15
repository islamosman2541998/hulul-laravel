<?php

namespace App\Jobs;

use App\Mail\JobApplicationAcknowledgement;
use App\Mail\JobApplicationReceived;
use App\Models\JobApplication;
use App\Models\User;
use App\Settings\MailSettings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/** Emails a job application (with its CV) to the recruitment addresses, and a short confirmation to the applicant. */
class SendJobApplicationMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $applicationId) {}

    public function handle(MailSettings $settings): void
    {
        $application = JobApplication::query()->findOrFail($this->applicationId);
        $recipients = array_values(array_filter($settings->jobs_recipients ?? [], fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)));
        if ($recipients === []) {
            throw new RuntimeException('No valid recipient addresses are configured for job applications.');
        }

        $failed = [];
        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new JobApplicationReceived($application));
            } catch (Throwable $e) {
                report($e);
                $failed[$email] = $e->getMessage();
            }
        }
        if (count($failed) === count($recipients)) {
            throw new RuntimeException(collect($failed)->map(fn ($error, $email) => "$email: $error")->implode("\n"));
        }
        $application->update([
            'mail_status' => 'sent',
            'mail_error' => $failed ? collect($failed)->map(fn ($error, $email) => "$email: $error")->implode("\n") : null,
        ]);

        if ($settings->auto_reply_enabled) {
            try {
                Mail::to($application->email)->queue(new JobApplicationAcknowledgement($application));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        JobApplication::query()->whereKey($this->applicationId)->update([
            'mail_status' => 'failed',
            'mail_error' => $exception?->getMessage(),
        ]);

        User::query()->role('super_admin')->where('notify_database', true)->get()
            ->each(function (User $user): void {
                Notification::make()->danger()->title(__('submissions.mail_failed'))
                    ->actions([Action::make('view')->label(__('submissions.open'))
                        ->url(url(config('hulul.admin_path').'/job-applications/'.$this->applicationId))->markAsRead()])
                    ->sendToDatabase($user);
            });
    }
}
