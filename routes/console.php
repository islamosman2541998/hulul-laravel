<?php

use App\Enums\ContentStatus;
use App\Models\ChatConversation;
use App\Models\FormSubmission;
use App\Models\JobApplication;
use App\Models\Post;
use App\Models\Project;
use App\Settings\MailSettings;
use App\Support\HomeImages;
use App\Support\Sitemap;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('front:hero-images', function () {
    $this->info('New optimized hero images: '.HomeImages::prepareHero());
})->purpose('Prepare smaller WebP copies of existing home hero photos and video posters');

// Scheduled articles and works become "published" on their time (spec 7.7, 7.10). The site already shows them
// from that minute; this keeps the status, the dashboard counts and the history right.
Artisan::command('content:publish-scheduled', function () {
    $n = 0;
    foreach ([Post::class, Project::class] as $model) {
        $model::query()->where('status', ContentStatus::Scheduled)->where('published_at', '<=', now())
            ->each(function ($item) use (&$n) {
                $item->update(['status' => ContentStatus::Published]);
                $n++;
            });
    }
    $this->info("Published {$n} scheduled item(s).");
})->purpose('Publish scheduled articles and works whose time has come');

Schedule::command('content:publish-scheduled')->everyMinute()->withoutOverlapping();

// Sitemaps are rebuilt on every save; this nightly run also catches scheduled items that went live (spec 6.3).
Artisan::command('seo:sitemap', function () {
    Sitemap::flush();
    Sitemap::index();
    foreach (Sitemap::PARTS as $part) {
        Sitemap::part($part);
    }
    $this->info('Sitemaps rebuilt.');
})->purpose('Rebuild the cached XML sitemaps');

Schedule::command('seo:sitemap')->dailyAt('03:00');

Artisan::command('submissions:anonymize-ip', function () {
    $days = app(MailSettings::class)->ip_retention_days;
    $count = FormSubmission::withTrashed()
        ->whereNotNull('ip')->where('created_at', '<', now()->subDays($days))
        ->update(['ip' => null]);
    $count += JobApplication::withTrashed()
        ->whereNotNull('ip')->where('created_at', '<', now()->subDays($days))
        ->update(['ip' => null]);
    $count += ChatConversation::query()
        ->whereNotNull('ip')->where('created_at', '<', now()->subDays($days))
        ->update(['ip' => null]);
    $this->info("Anonymized {$count} submission IP address(es).");
})->purpose('Remove old IP addresses from form submissions');

Schedule::command('submissions:anonymize-ip')->dailyAt('04:00');
