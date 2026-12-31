<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => Phone::latinDigits($this->input('phone'))]);
        }
    }

    /** Contact and start-a-project use the same form. Only the name and the phone are required. */
    public function rules(): array
    {
        $shared = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', Phone::RULE],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
            'page_url' => ['nullable', 'url', 'max:2000'],
            'referrer' => ['nullable', 'url', 'max:2000'],
            'utm_source' => ['nullable', 'string', 'max:255'],
            'utm_medium' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'cf-turnstile-response' => [Rule::requiredIf((bool) config('services.turnstile.secret')), 'nullable', 'string', 'max:2048'],
        ];

        return $shared + [
            'company' => ['nullable', 'string', 'max:150'],
            'service' => ['nullable', 'string', 'max:100', Rule::in(array_merge(Service::query()->pluck('slug')->all(), ['other']))],
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'consent.accepted' => __('front_forms.consent_required'),
            'website.max' => __('front_forms.invalid'),
            'cf-turnstile-response.required' => __('front_forms.challenge_required'),
        ];
    }
}
