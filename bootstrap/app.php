<?php

use App\Http\Middleware\CanonicalUrl;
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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // TEMP-LW404: find why the dashboard upload returns 404 (remove after)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (str_starts_with($request->path(), 'livewire')) {
                logger()->warning('TEMP-LW404', [
                    'msg' => $e->getMessage(), 'at' => $e->getFile().':'.$e->getLine(),
                    'prev' => $e->getPrevious() ? get_class($e->getPrevious()).': '.$e->getPrevious()->getMessage() : null,
                    'trace' => collect($e->getTrace())->take(10)->map(fn ($f) => ($f['class'] ?? '').($f['type'] ?? '').($f['function'] ?? '').' '.basename($f['file'] ?? '').':'.($f['line'] ?? ''))->all(),
                    'len' => strlen($request->getContent()), 'ct' => $request->header('Content-Type'), 'xlw' => $request->header('X-Livewire'),
                    'calls' => collect($request->input('components', []))->map(fn ($c) => [json_decode($c['snapshot'] ?? '{}', true)['memo']['name'] ?? '?', collect($c['calls'] ?? [])->pluck('method')->all(), array_keys($c['updates'] ?? [])])->all(),
                ]);
            }

            return null;
        });
        // Front 404 (spec 6.5): a saved redirect first, then the log, then the 404 page in the visitor's language.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => NotFound::handle($request));
    })->create();
