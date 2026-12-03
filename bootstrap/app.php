<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\CrossSiteWrites;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LimitRequestBody;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\ResponseHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/healthz',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Outermost, so every answer carries an id, even one that never
        // reached a route.
        $middleware->prepend(RequestId::class);
        $middleware->append(ResponseHeaders::class);
        $middleware->append(ContentSecurityPolicy::class);

        // The api group is stateless: no session, and so no CSRF check. A page
        // on another site can still drive a visitor's browser into the list,
        // so writes must come from our own pages. Bodies are capped, as the
        // form route does too.
        $middleware->api(prepend: [
            CrossSiteWrites::class,
            LimitRequestBody::class,
        ]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
