<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // In production a Caddy reverse proxy sits in front of the app and reaches it
        // through Docker's bridge network. Trust X-Forwarded-For/-Proto only from
        // private addresses, so the visitor's real IP (for click analytics) and
        // https (for secure cookies and URLs) come through, but can't be spoofed
        // by a client talking to the app directly.
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            'shortlink.expiration' => \App\Http\Middleware\CheckShortlinkExpiration::class,
            'log.auth' => \App\Http\Middleware\LogAuthStatus::class,
        ]);
        $middleware->api(append: [
            Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            'shortlink.expiration' => \App\Http\Middleware\CheckShortlinkExpiration::class,
            'log.auth' => \App\Http\Middleware\LogAuthStatus::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withCommands([
        \App\Console\Commands\GenerateShortlinkTestData::class,
    ])->create();
