<?php

namespace App\Support;

use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Tells Bing, Yandex and others that pages changed (spec 6.3), when turned on in the SEO settings. */
class IndexNow
{
    /** @param  list<string>  $urls */
    public static function submit(array $urls): void
    {
        $s = app(SeoSettings::class);
        if (! $s->indexnow_enabled || ! $urls || app()->environment('local', 'testing')) {
            return;
        }
        $host = parse_url(url('/'), PHP_URL_HOST);
        dispatch(function () use ($urls, $s, $host) {
            try {
                Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
                    'host' => $host,
                    'key' => $s->indexnow_key,
                    'keyLocation' => url($s->indexnow_key.'.txt'),
                    'urlList' => array_values(array_unique($urls)),
                ]);
            } catch (\Throwable $e) {
                Log::warning('IndexNow: '.$e->getMessage());
            }
        })->afterResponse();
    }
}
