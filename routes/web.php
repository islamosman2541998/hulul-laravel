<?php

use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\FormSubmissionController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\SetFrontLocale;
use App\Support\Front;
use App\Support\Sitemap;
use Illuminate\Support\Facades\Route;

// Dashboard language switch (spec 7.1): saved on the user, or in the session on the login page.
Route::get(config('hulul.admin_path').'/locale/{locale}', function (string $locale) {
    session(['admin_locale' => $locale]);
    request()->user()?->forceFill(['locale' => $locale])->save();

    return redirect()->back(fallback: url(config('hulul.admin_path')));
})->whereIn('locale', ['ar', 'en'])->name('admin.locale');

// Signed preview of drafts (spec 7.10), one hour.
Route::get('preview/{type}/{id}', PreviewController::class)
    ->middleware('signed')->whereNumber('id')->name('preview');

// Search engine and browser files (spec 6.1, 6.3).
Route::controller(SeoController::class)->group(function () {
    Route::get('sitemap.xml', 'sitemapIndex')->name('sitemap');
    Route::get('sitemap-{part}.xml', 'sitemap')->whereIn('part', Sitemap::PARTS);
    Route::get('robots.txt', 'robots');
    Route::get('llms.txt', 'llms');
    Route::get('site.webmanifest', 'manifest');
    Route::get('{key}.txt', 'indexNowKey')->where('key', '[a-z0-9]{32}');
});

// Old static links (*.html) -> clean links, 301 (spec 1.3).
Route::get('{path}.html', function (string $path) {
    $path = preg_replace('#(^|/)index$#', '', $path);

    return redirect(url($path ?: '/'), 301);
})->where('path', '.*');

// Front site: English at the root, Arabic under /ar (spec 1.3).
foreach (Front::LOCALES as $locale) {
    Route::prefix($locale === Front::DEFAULT_LOCALE ? '' : $locale)
        ->middleware(SetFrontLocale::class.':'.$locale)
        ->name($locale.'.')
        ->controller(FrontController::class)
        ->group(function () {
            Route::get('/', 'home')->name('home');
            Route::get('home/work/{slug}', 'homeWork')->name('home.work');
            Route::get('about', 'about')->name('about');
            Route::get('services', 'services')->name('services');
            Route::get('services/{slug}', 'service')->name('service');
            Route::get('work', 'work')->name('work');
            Route::get('work/{slug}', 'workShow')->name('work.show');
            Route::get('success-stories', 'successStories')->name('success');
            Route::get('blog', 'blog')->name('blog');
            Route::get('blog/category/{slug}', 'category')->name('category');
            Route::get('blog/{slug}', 'post')->name('post');
            Route::get('feed', 'feed')->name('feed');
            Route::get('contact', 'contact')->name('contact');
            Route::post('contact', [FormSubmissionController::class, 'contact'])->middleware('throttle:5,1')->name('contact.submit');
            Route::get('start-project', 'startProject')->name('start');
            Route::post('start-project', [FormSubmissionController::class, 'start'])->middleware('throttle:5,1')->name('start.submit');
            Route::get('thank-you', 'thanks')->name('thanks');
            Route::get('jobs', [JobController::class, 'index'])->name('jobs');
            Route::get('jobs/{slug}', [JobController::class, 'show'])->name('job');
            Route::post('jobs/apply', [JobController::class, 'apply'])->middleware('throttle:5,1')->name('jobs.apply');
            Route::post('chat', [ChatbotController::class, 'message'])->middleware('throttle:chat')->name('chat');
            Route::post('chat/lead', [ChatbotController::class, 'lead'])->middleware('throttle:chat-lead')->name('chat.lead');
            Route::get('privacy', 'privacy')->name('privacy');
            Route::get('terms', 'terms')->name('terms');
        });
}
