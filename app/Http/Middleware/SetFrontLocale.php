<?php

namespace App\Http\Middleware;

use App\Support\Front;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Sets the site language from the route group (en at the root, ar under /ar) and shares the content with the views. */
class SetFrontLocale
{
    public function handle(Request $request, Closure $next, string $locale = Front::DEFAULT_LOCALE): Response
    {
        app()->setLocale($locale);

        $path = trim($request->path(), '/');
        if ($locale !== Front::DEFAULT_LOCALE) {
            $path = trim(preg_replace('#^'.preg_quote($locale, '#').'(/|$)#', '', $path), '/');
        }
        Front::$path = $path;

        $C = Front::content($locale);
        $data = Front::data();
        View::share([
            'C' => $C,
            'T' => $C['T'],
            'V' => $C['V'],
            'site' => $data['site'],
            'lang' => $locale,
            'rtl' => $C['T']['dir'] === 'rtl',
        ]);

        return $next($request);
    }
}
