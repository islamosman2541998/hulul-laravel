<?php

namespace App\Providers;

use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Short names for the front views: Front::url(), Icon::get()
        AliasLoader::getInstance()->alias('Front', \App\Support\Front::class);
        AliasLoader::getInstance()->alias('Icon', \App\Support\Icons::class);
        AliasLoader::getInstance()->alias('Content', \App\Support\Content::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // full-page screenshots (1440 x 8000) need more memory than PHP's usual 128M while their sizes are made (spec 4.3)
        \Illuminate\Support\Facades\Event::listen(\Spatie\MediaLibrary\Conversions\Events\ConversionWillStartEvent::class, function () {
            $limit = trim((string) ini_get('memory_limit'));
            $bytes = (int) $limit * (['g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10][strtolower(substr($limit, -1))] ?? 1);
            if ($limit !== '-1' && $bytes < (512 << 20)) {
                ini_set('memory_limit', '512M');
            }
        });

        // keep the last 30 versions of each content item (spec 7.10)
        \Spatie\Activitylog\Models\Activity::created(function ($activity) {
            if (! $activity->subject_type || ! $activity->subject_id) {
                return;
            }
            $keep = \Spatie\Activitylog\Models\Activity::query()
                ->where('subject_type', $activity->subject_type)->where('subject_id', $activity->subject_id)
                ->latest('id')->limit(30)->pluck('id');
            \Spatie\Activitylog\Models\Activity::query()
                ->where('subject_type', $activity->subject_type)->where('subject_id', $activity->subject_id)
                ->whereNotIn('id', $keep)->delete();
        });
    }
}
