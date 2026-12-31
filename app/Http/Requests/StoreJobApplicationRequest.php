<?php

namespace App\Http\Requests;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJobApplicationRequest extends FormRequest
{
    /** Largest CV accepted, in KB (5 MB). */
    public const CV_MAX_KB = 5120;

    public const CV_TYPES = ['pdf', 'doc', 'docx'];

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

    public function rules(): array
    {
        return [
            'vacancy' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', Phone::RULE],
            'city' => ['nullable', 'string', 'max:150'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:500'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:500'],
            'expected_salary' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:5000'],
            'cv' => ['required', 'file', 'max:'.self::CV_MAX_KB, 'mimes:'.implode(',', self::CV_TYPES)],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
            'page_url' => ['nullable', 'url', 'max:2000'],
            'referrer' => ['nullable', 'url', 'max:2000'],
            'utm_source' => ['nullable', 'string', 'max:255'],
            'utm_medium' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'cf-turnstile-response' => [Rule::requiredIf((bool) config('services.turnstile.secret')), 'nullable', 'string', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'cv.required' => __('jobs.front.cv_err'),
            'cv.file' => __('jobs.front.cv_err'),
            'cv.max' => __('jobs.front.cv_err'),
            'cv.mimes' => __('jobs.front.cv_err'),
            'linkedin_url.url' => __('jobs.front.url_err'),
            'portfolio_url.url' => __('jobs.front.url_err'),
            'consent.accepted' => __('front_forms.consent_required'),
            'website.max' => __('front_forms.invalid'),
            'cf-turnstile-response.required' => __('front_forms.challenge_required'),
        ];
    }
}
