<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One address for the whole site: http://, www. and /index.php/ requests get a 301 to the APP_URL version,
 * so search engines index a single copy of every page. On when CANONICAL_REDIRECT=true (or APP_ENV=production).
 */
class CanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $base = parse_url((string) config('app.url'));
        if (! config('hulul.canonical_redirect') || empty($base['host']) || ! $request->isMethodSafe()) {
            return $next($request);
        }

        $scheme = $base['scheme'] ?? 'https';
        $path = preg_replace('#^/index\.php(?=/|$)#', '', $request->getPathInfo()) ?: '/';
        $viaIndex = str_starts_with($request->getRequestUri(), '/index.php');
        if ($request->getScheme() === $scheme && strcasecmp($request->getHost(), $base['host']) === 0 && ! $viaIndex) {
            return $next($request);
        }

        $port = isset($base['port']) ? ':'.$base['port'] : '';
        $query = $request->getQueryString();

        return redirect()->to($scheme.'://'.$base['host'].$port.($path === '/' ? '' : $path).($query ? '?'.$query : ''), 301);
    }
}
