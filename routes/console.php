<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled articles and works become "published" on their time (spec 7.7, 7.10). The site already shows them
// from that minute; this keeps the status, the dashboard counts and the history right.
Artisan::command('content:publish-scheduled', function () {
    $n = 0;
    foreach ([\App\Models\Post::class, \App\Models\Project::class] as $model) {
        $model::query()->where('status', \App\Enums\ContentStatus::Scheduled)->where('published_at', '<=', now())
            ->each(function ($item) use (&$n) {
                $item->update(['status' => \App\Enums\ContentStatus::Published]);
                $n++;
            });
    }
    $this->info("Published {$n} scheduled item(s).");
})->purpose('Publish scheduled articles and works whose time has come');

\Illuminate\Support\Facades\Schedule::command('content:publish-scheduled')->everyMinute()->withoutOverlapping();

// Sitemaps are rebuilt on every save; this nightly run also catches scheduled items that went live (spec 6.3).
Artisan::command('seo:sitemap', function () {
    \App\Support\Sitemap::flush();
    \App\Support\Sitemap::index();
    foreach (\App\Support\Sitemap::PARTS as $part) {
        \App\Support\Sitemap::part($part);
    }
    $this->info('Sitemaps rebuilt.');
})->purpose('Rebuild the cached XML sitemaps');

\Illuminate\Support\Facades\Schedule::command('seo:sitemap')->dailyAt('03:00');
