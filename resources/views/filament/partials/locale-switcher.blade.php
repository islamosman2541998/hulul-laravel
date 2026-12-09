{{-- AR / EN switch for the dashboard (topbar + login page) --}}
@php
    $other = app()->getLocale() === 'ar' ? 'en' : 'ar';
@endphp
<a href="{{ route('admin.locale', $other) }}"
   @class(['hl-locale', $class ?? null])
   hreflang="{{ $other }}"
   title="{{ __('admin.switch_language') }}">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
    <span>{{ $other === 'ar' ? 'عربي' : 'English' }}</span>
</a>
