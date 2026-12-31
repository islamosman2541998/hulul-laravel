<?php

namespace App\Providers;

use App\Support\Content;
use App\Support\Front;
use App\Support\Icons;
use App\Support\ResponseCompression;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\MediaLibrary\Conversions\Events\ConversionWillStartEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Short names for the front views: Front::url(), Icon::get()
        AliasLoader::getInstance()->alias('Front', Front::class);
        AliasLoader::getInstance()->alias('Icon', Icons::class);
        AliasLoader::getInstance()->alias('Content', Content::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gzip text responses after RequestHandled listeners (such as Livewire asset injection) finish editing HTML.
        $this->app->booted(function (): void {
            Event::listen(RequestHandled::class, function (RequestHandled $event): void {
                ResponseCompression::handle($event->request, $event->response);
            });
        });

        // the site chat has its own counters, so chatting never uses up the contact forms' limit (or the other way round)
        // a burst limit, and a daily one so a script cannot run up the AI provider bill with new chats
        RateLimiter::for('chat', fn (Request $request) => [
            Limit::perMinute(20)->by('chat|'.$request->ip()),
            Limit::perDay(150)->by('chat-day|'.$request->ip()),
        ]);
        RateLimiter::for('chat-lead', fn (Request $request) => Limit::perMinute(5)->by('chat-lead|'.$request->ip()));

        // full-page screenshots (1440 x 8000) need more memory than PHP's usual 128M while their sizes are made (spec 4.3)
        Event::listen(ConversionWillStartEvent::class, function () {
            $limit = trim((string) ini_get('memory_limit'));
            $bytes = (int) $limit * (['g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10][strtolower(substr($limit, -1))] ?? 1);
            if ($limit !== '-1' && $bytes < (512 << 20)) {
                ini_set('memory_limit', '512M');
            }
        });

        // keep the last 30 versions of each content item (spec 7.10)
        Activity::created(function ($activity) {
            if (! $activity->subject_type || ! $activity->subject_id) {
                return;
            }
            $keep = Activity::query()
                ->where('subject_type', $activity->subject_type)->where('subject_id', $activity->subject_id)
                ->latest('id')->limit(30)->pluck('id');
            Activity::query()
                ->where('subject_type', $activity->subject_type)->where('subject_id', $activity->subject_id)
                ->whereNotIn('id', $keep)->delete();
        });
    }
}
