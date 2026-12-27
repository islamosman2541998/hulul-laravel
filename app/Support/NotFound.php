<?php

namespace App\Support;

use App\Http\Middleware\SetFrontLocale;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * What a missing front page does (spec 6.5): follow a redirect saved in the dashboard (counting the hit),
 * or send an old site's link to its page now (LegacyUrls), otherwise log the path and show the 404 page in the language of the link. The dashboard, JSON
 * requests and missing files (images, scripts) keep Laravel's plain response.
 */
class NotFound
{
    private const FILE_EXT = '/\.(png|jpe?g|gif|webp|avif|svg|ico|css|js|map|woff2?|ttf|otf|mp4|webm|pdf|xml|txt|json)$/i';

    public static function handle(Request $request): ?Response
    {
        $path = Redirect::clean($request->path());
        $admin = trim(config('hulul.admin_path'), '/');
        if ($request->expectsJson() || $path === $admin || str_starts_with($path, $admin.'/') || str_starts_with($path, 'livewire')) {
            return null;
        }

        try {
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                $redirect = Redirect::query()->where('is_active', true)->where('from_path', $path)->first();
                if ($redirect) {
                    $redirect->timestamps = false;
                    $redirect->forceFill(['hits' => $redirect->hits + 1, 'last_hit_at' => now()])->save();
                    $qs = $request->getQueryString();

                    return redirect()->away($redirect->target().($qs ? (str_contains($redirect->target(), '?') ? '&' : '?').$qs : ''), $redirect->status);
                }
            }

            if (preg_match(self::FILE_EXT, $path) || str_starts_with($path, 'storage/')) {
                return null;
            }
            if (($request->isMethod('GET') || $request->isMethod('HEAD')) && ($legacy = LegacyUrls::target($path)) !== null) {
                return redirect()->away(url('/'.$legacy), 301);
            }

            NotFoundLog::hit($path, $request->headers->get('referer'));

            SetFrontLocale::apply(SetFrontLocale::localeFromPath($path), $path);
            $seo = Seo::make(__('front.V.notFound.title'), __('front.V.notFound.lead'));
            $seo->noindex = true;
            $seo->canonical = '';
            $seo->alternates = [];

            return response()->view('front.pages.not-found', ['seo' => $seo, 'active' => ''], 404);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
