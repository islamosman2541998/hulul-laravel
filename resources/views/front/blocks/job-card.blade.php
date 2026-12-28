{{-- one open position in a list: $job, $n (number shown), $J (jobs.front texts) --}}
<li class="jcard" data-dept="{{ $job->department ? substr(md5($job->department), 0, 8) : 'none' }}">
  <a href="{{ Front::url('jobs/'.$job->slug) }}">
    <span class="jcard__num" dir="ltr">{{ Front::pad($n) }}</span>
    <div class="jcard__main">
      <h3>{{ $job->title }}</h3>
      @if (filled($job->summary))<p>{{ Front::txt($job->summary) }}</p>@endif
    </div>
    <ul class="jcard__meta">
      @if (filled($job->department))<li class="tag">{{ $job->department }}</li>@endif
      @if ($place = $job->place())<li class="tag">{{ $place }}</li>@endif
      <li class="tag">{{ __('jobs.employment_types.'.$job->employment_type) }}</li>
      <li class="tag">{{ __('jobs.work_modes.'.$job->work_mode) }}</li>
    </ul>
    <span class="jcard__go" aria-hidden="true">{{ Icon::get('arrow', $rtl ? 'i' : 'i i--flip') }}</span>
    <span class="sr-only">{{ $J['view'] }}</span>
  </a>
</li>
