<?php

use App\Exceptions\SafeExceptionRenderer;
use App\Http\Middleware\EnforceRequestLimits;
use App\Http\Middleware\SecurityHeaders;
use App\Services\SecurityBanService;
use App\Support\CloudflareProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: CloudflareProxies::cidrs(),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->encryptCookies(except: [
            SecurityBanService::DEVICE_COOKIE_NAME,
        ]);
        $middleware->append(SecurityHeaders::class);
        $middleware->append(EnforceRequestLimits::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(
            fn (Throwable $e, Request $request) => app(SafeExceptionRenderer::class)->render($e, $request),
        );
    })->create();
