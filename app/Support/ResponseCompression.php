<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gzips pages and other text responses when the browser accepts it. The hosting serves PHP responses uncompressed,
 * and the home page alone is about 100 KB of HTML, so this cuts the first download on phones to about a fifth.
 * Runs on RequestHandled after all providers boot so Livewire can inject its scripts into the uncompressed HTML first.
 */
class ResponseCompression
{
    private const MIN_BYTES = 1024;

    public static function handle(Request $request, Response $response): void
    {
        if (! self::shouldCompress($request, $response)) {
            return;
        }

        $compressed = gzencode((string) $response->getContent(), 6);
        if ($compressed === false) {
            return;
        }

        $original = $response instanceof LaravelResponse ? $response->original : null;
        $response->setContent($compressed);
        if ($response instanceof LaravelResponse) {
            $response->original = $original;
        }

        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $response->setVary('Accept-Encoding', false);
    }

    private static function shouldCompress(Request $request, Response $response): bool
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse || ! function_exists('gzencode')) {
            return false;
        }

        if ($request->isMethod('HEAD') || $response->headers->has('Content-Encoding') || in_array($response->getStatusCode(), [204, 304], true)) {
            return false;
        }

        if (! str_contains(strtolower((string) $request->headers->get('Accept-Encoding')), 'gzip') || filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $type = strtolower((string) $response->headers->get('Content-Type'));

        return preg_match('~^(text/|application/(json|xml|rss\+xml|atom\+xml|ld\+json|javascript))~', $type) === 1
            && strlen((string) $response->getContent()) >= self::MIN_BYTES;
    }
}
