<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\VerifiesTurnstile;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Jobs\SendJobApplicationMail;
use App\Models\JobApplication;
use App\Models\Page;
use App\Models\User;
use App\Models\Vacancy;
use App\Support\Content;
use App\Support\Front;
use App\Support\Schema;
use App\Support\Seo;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Throwable;

/** Careers: /jobs (open positions + open application), /jobs/{slug} (one position + its form), and the form's endpoint. */
class JobController extends Controller
{
    use VerifiesTurnstile;

    private function page(): Page
    {
        $page = Content::page('jobs');
        abort_unless($page && $page->isPublic(), 404);

        return $page;
    }

    public function index(): View
    {
        return $this->renderIndex($this->page());
    }

    public function renderIndex(Page $page): View
    {
        $jobs = Content::vacancies();
        $seo = Seo::make($page->title, $page->intro, $page)
            ->schema(Schema::collection($page->title, (string) $page->intro, $jobs->map(fn (Vacancy $v) => Front::url('jobs/'.$v->slug))));

        return view('front.pages.jobs', ['page' => $page, 'jobs' => $jobs, 'seo' => $seo, 'active' => 'jobs']);
    }

    public function show(string $slug): View
    {
        $this->page();
        $job = Content::vacancy($slug);
        abort_if(! $job, 404);

        return $this->renderJob($job);
    }

    public function renderJob(Vacancy $job): View
    {
        $seo = Seo::make($job->title, (string) $job->summary ?: $job->title, $job);
        $others = Content::vacancies()->reject(fn (Vacancy $v) => $v->id === $job->id)->take(3)->values();

        return view('front.pages.job', [
            'job' => $job, 'others' => $others, 'page' => Content::page('jobs'), 'active' => 'jobs',
            'seo' => $job->isOpen() ? $seo->schema(Schema::jobPosting($job, $seo)) : $seo,
        ]);
    }

    public function apply(StoreJobApplicationRequest $request): JsonResponse
    {
        if (filled($request->input('website')) || ! $this->validChallenge($request)) {
            return response()->json(['message' => __('front_forms.invalid')], 422);
        }

        // a position that is no longer open is kept as an open application, so nothing sent is lost
        $vacancy = filled($slug = $request->input('vacancy'))
            ? Vacancy::query()->where('slug', $slug)->visible()->open()->first()
            : null;

        $file = $request->file('cv');
        // the stored name never uses what the visitor sent: a random name and a known extension
        $extension = collect([$file->guessExtension(), strtolower($file->getClientOriginalExtension())])
            ->first(fn ($e) => in_array($e, StoreJobApplicationRequest::CV_TYPES, true)) ?? 'bin';
        $path = $file->storeAs(JobApplication::DIR.'/'.now()->format('Y/m'), Str::uuid().'.'.$extension, JobApplication::DISK);
        $data = $request->safe();

        $application = JobApplication::create([
            'vacancy_id' => $vacancy?->id,
            'vacancy_title' => $vacancy?->title,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city' => $data['city'] ?? null,
            'experience_years' => $data['experience_years'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
            'portfolio_url' => $data['portfolio_url'] ?? null,
            'expected_salary' => $data['expected_salary'] ?? null,
            'message' => $data['message'] ?? null,
            'cv_path' => $path,
            'cv_name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
            'cv_size' => (int) $file->getSize(),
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
            SendJobApplicationMail::dispatch($application->id);
        } catch (Throwable $e) {
            $application->update(['mail_status' => 'failed', 'mail_error' => $e->getMessage()]);
            report($e);
        }

        try {
            User::query()->permittedTo('ViewAny:JobApplication')->get()->each(function (User $user) use ($application): void {
                if (! $user->notify_database) {
                    return;
                }
                $locale = $user->locale ?? 'ar';
                Notification::make()
                    ->title(trans('jobs.new_application', ['name' => $application->name], $locale))
                    ->body($application->positionLabel($locale))
                    ->actions([Action::make('view')->label(trans('front_forms.open', [], $locale))
                        ->url(url(config('hulul.admin_path').'/job-applications/'.$application->id))->markAsRead()])
                    ->sendToDatabase($user);
            });
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json(['message' => __('jobs.front.success')], 201);
    }
}
