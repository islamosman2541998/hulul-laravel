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
