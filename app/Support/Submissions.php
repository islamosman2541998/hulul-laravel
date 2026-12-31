<?php

namespace App\Support;

use App\Jobs\SendSubmissionMail;
use App\Models\FormSubmission;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

/** Tells the team about a new message from the site: the email job, and a dashboard notification for whoever may read messages. */
class Submissions
{
    public static function notifyTeam(FormSubmission $submission): void
    {
        try {
            SendSubmissionMail::dispatch($submission->id);
        } catch (Throwable $e) {
            $submission->update(['mail_status' => 'failed', 'mail_error' => $e->getMessage()]);
            report($e);
        }

        try {
            User::query()->permittedTo('ViewAny:FormSubmission')->get()->each(function (User $user) use ($submission): void {
                if (! $user->notify_database) {
                    return;
                }

                Notification::make()
                    ->title(trans('front_forms.new_message', ['name' => $submission->name], $user->locale ?? 'ar'))
                    ->actions([Action::make('view')->label(trans('front_forms.open', [], $user->locale ?? 'ar'))
                        ->url(url(config('hulul.admin_path').'/form-submissions/'.$submission->id))->markAsRead()])
                    ->sendToDatabase($user);
            });
        } catch (Throwable $e) {
            report($e);
        }
    }
}
