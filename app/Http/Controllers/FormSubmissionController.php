<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\VerifiesTurnstile;
use App\Http\Requests\StoreSubmissionRequest;
use App\Models\FormSubmission;
use App\Support\Submissions;
use Illuminate\Http\JsonResponse;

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

        Submissions::notifyTeam($submission);

        return response()->json(['message' => __('front_forms.success')], 201);
    }
}
