<x-mail::message>
# {{ trans('front_forms.mail_new_title', [], $submission->locale) }}

**{{ trans('front_forms.mail_form', [], $submission->locale) }}:** {{ trans('front_forms.'.$submission->form, [], $submission->locale) }}  
**{{ trans('front_forms.mail_name', [], $submission->locale) }}:** {{ $submission->name }}  
@if ($submission->email)
**{{ trans('front_forms.mail_email', [], $submission->locale) }}:** {{ $submission->email }}  
@endif
**{{ trans('front_forms.mail_phone', [], $submission->locale) }}:** {{ $submission->phone }}  
@if ($submission->company)
**{{ trans('front_forms.mail_company', [], $submission->locale) }}:** {{ $submission->company }}  
@endif
@if ($submission->sector)
**{{ trans('front_forms.mail_sector', [], $submission->locale) }}:** {{ $submission->sector }}  
@endif
@if ($submission->services)
**{{ trans('front_forms.mail_services', [], $submission->locale) }}:** {{ implode(', ', $submission->services) }}
@endif

{{ $submission->message }}

<x-mail::button :url="$adminUrl">
{{ trans('front_forms.open', [], $submission->locale) }}
</x-mail::button>

Hulul
</x-mail::message>
