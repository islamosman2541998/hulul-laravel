<?php

namespace App\Http\Requests;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $shared = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[+0-9 ()-]{8,40}$/'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:0'],
            'page_url' => ['nullable', 'url', 'max:2000'],
            'referrer' => ['nullable', 'url', 'max:2000'],
            'utm_source' => ['nullable', 'string', 'max:255'],
            'utm_medium' => ['nullable', 'string', 'max:255'],
            'utm_campaign' => ['nullable', 'string', 'max:255'],
            'cf-turnstile-response' => [Rule::requiredIf((bool) config('services.turnstile.secret')), 'nullable', 'string', 'max:2048'],
        ];

        if ($this->routeIs('*.start.submit')) {
            return $shared + [
                'company' => ['required', 'string', 'max:150'],
                'sector' => ['required', 'string', 'max:150'],
                'services' => ['required', 'array', 'min:1'],
                'services.*' => ['required', 'string', 'max:100', Rule::exists('services', 'slug')],
                'details' => ['required', 'string', 'max:10000'],
            ];
        }

        return $shared + [
            'company' => ['nullable', 'string', 'max:150'],
            'service' => ['required', 'string', 'max:100', Rule::in(array_merge(Service::query()->pluck('slug')->all(), ['other']))],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'consent.accepted' => __('front_forms.consent_required'),
            'services.required' => __('front_forms.services_required'),
            'website.max' => __('front_forms.invalid'),
            'cf-turnstile-response.required' => __('front_forms.challenge_required'),
        ];
    }
}
