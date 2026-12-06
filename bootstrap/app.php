<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway's edge terminates TLS and replaces X-Forwarded-* with the real
        // values, so trust it for the scheme and host. It publishes no stable proxy
        // ranges, so a fixed CIDR list would silently break https detection.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT);

        // Read the client IP from the edge-set X-Real-IP, and send the hardening headers.
        $middleware->prepend(\App\Http\Middleware\UseEdgeClientIp::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
