<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\VerifiesTurnstile;
use App\Http\Requests\StoreSubmissionRequest;
use App\Jobs\SendSubmissionMail;
use App\Models\FormSubmission;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Throwable;

class FormSubmissionController extends Controller
{
    use VerifiesTurnstile;

    public function contact(StoreSubmissionRequest $request): JsonResponse
    {
        return $this->store($request, 'contact');
    }

    public function start(StoreSubmissionRequest $request): JsonResponse
    {
        return $this->store($request, 'start_project');
    }

    private function store(StoreSubmissionRequest $request, string $form): JsonResponse
    {
        if (filled($request->input('website')) || ! $this->validChallenge($request)) {
            return response()->json(['message' => __('front_forms.invalid')], 422);
        }

        $data = $request->safe()->only([
            'name', 'email', 'phone', 'company', 'message', 'service', 'page_url', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign',
        ]);
        $submission = FormSubmission::create([
            'form' => $form,
            'name' => $data['name'],
            // empty text rather than null: also works on a database where these columns are not nullable yet
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'],
            'company' => $data['company'] ?? null,
            'services' => filled($data['service'] ?? null) ? [$data['service']] : [],
            'message' => $data['message'] ?? '',
            'locale' => app()->getLocale(),
            'page_url' => $data['page_url'] ?? null,
            'referrer' => $data['referrer'] ?? null,
            'utm_source' => $data['utm_source'] ?? null,
            'utm_medium' => $data['utm_medium'] ?? null,
            'utm_campaign' => $data['utm_campaign'] ?? null,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'consent_at' => now(),
        ]);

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

        return response()->json(['message' => __('front_forms.success')], 201);
    }
}
