@php($a = $application)
<x-mail::message>
# {{ trans('jobs.mail_title', [], 'ar') }}

**{{ trans('jobs.applications.position', [], 'ar') }}:** {{ $a->positionLabel('ar') }}  
**{{ trans('front_forms.mail_name', [], 'ar') }}:** {{ $a->name }}  
**{{ trans('front_forms.mail_email', [], 'ar') }}:** {{ $a->email }}  
**{{ trans('front_forms.mail_phone', [], 'ar') }}:** {{ $a->phone }}  
@if ($a->city)
**{{ trans('jobs.front.city', [], 'ar') }}:** {{ $a->city }}  
@endif
@if ($a->experience_years !== null)
**{{ trans('jobs.front.experience', [], 'ar') }}:** {{ $a->experience_years }}  
@endif
@if ($a->expected_salary)
**{{ trans('jobs.front.salary', [], 'ar') }}:** {{ $a->expected_salary }}  
@endif
@if ($a->linkedin_url)
**LinkedIn:** {{ $a->linkedin_url }}  
@endif
@if ($a->portfolio_url)
**{{ trans('jobs.front.portfolio', [], 'ar') }}:** {{ $a->portfolio_url }}  
@endif

@if ($a->message)
{{ $a->message }}
@endif

{{ $attached ? trans('jobs.mail_cv_attached', [], 'ar') : trans('jobs.mail_cv_dashboard', [], 'ar') }}

<x-mail::button :url="$adminUrl">
{{ trans('front_forms.open', [], 'ar') }}
</x-mail::button>

Hulul
</x-mail::message>
