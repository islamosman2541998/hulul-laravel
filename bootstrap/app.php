<?php

use App\Http\Middleware\CanonicalUrl;
use App\Http\Middleware\CompressResponse;
use App\Http\Middleware\SecurityHeaders;
use App\Support\NotFound;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // http://, www. and /index.php/ go to the APP_URL address (one indexed copy of every page)
        $middleware->prepend(CanonicalUrl::class);
        // gzip for pages, feeds and sitemaps (the hosting does not compress PHP responses)
        $middleware->append(CompressResponse::class);
        // browser protection headers (https only, no framing by other sites, no type guessing, short referrer)
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Front 404 (spec 6.5): a saved redirect first, then the log, then the 404 page in the visitor's language.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => NotFound::handle($request));
    })->create();
