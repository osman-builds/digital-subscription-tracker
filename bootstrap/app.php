<?php

use App\Exceptions\SafeExceptionRenderer;
use App\Http\Middleware\EnforceRequestLimits;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustCloudflareConnectingIp;
use App\Models\User;
use App\Services\SecurityBanService;
use App\Support\CloudflareProxies;
use App\Support\SignedDeviceCookie;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(static function (Request $request): string {
            $user = $request->user();

            return ($user instanceof User
                && $user->isAdmin()
                && $user->hasRealVerifiedEmail()
                && Route::has('admin.index'))
                ? route('admin.index')
                : route('dashboard');
        });
        $middleware->prepend(TrustCloudflareConnectingIp::class);
        $middleware->trustProxies(
            at: CloudflareProxies::cidrs(),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->trustHosts(
            at: static function (): array {
                $patterns = [];
                $appHost = parse_url((string) config('app.url', ''), PHP_URL_HOST);
                if (is_string($appHost) && $appHost !== '') {
                    $bareHost = preg_replace('/^www\./i', '', $appHost) ?: $appHost;
                    $patterns[] = '^(www\.)?'.preg_quote($bareHost, '/').'$';
                }

                if (! app()->isProduction()) {
                    $patterns[] = '^localhost$';
                    $patterns[] = '^127\.0\.0\.1$';
                    $patterns[] = '^[a-z0-9-]+\.test$';
                }

                return array_values(array_unique($patterns));
            },
            subdomains: false
        );
        $middleware->encryptCookies(except: [
            SecurityBanService::DEVICE_COOKIE_NAME,
            SignedDeviceCookie::HOST_COOKIE_NAME,
        ]);
        $middleware->append(SecurityHeaders::class);
        $middleware->append(EnforceRequestLimits::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(
            fn (Throwable $e, Request $request) => app(SafeExceptionRenderer::class)->render($e, $request),
        );
    })->create();
