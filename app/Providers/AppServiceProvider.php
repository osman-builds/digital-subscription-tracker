<?php

namespace App\Providers;

use App\Auth\SandboxUserProvider;
use App\Contracts\AiProviderInterface;
use App\Models\Category;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use App\Services\Ai\ResilientAiProvider;
use App\Services\FxRateService;
use App\Services\SandboxCategoryStore;
use App\Services\SandboxSubscriptionStore;
use App\Services\SecurityBanService;
use App\Support\IpNormalizer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    private const HOURLY_KEY_PREFIX = 'hourly:';

    private const MSG_PERMANENTLY_RESTRICTED = 'Access permanently restricted due to repeated malicious or automated activity.';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(FxRateService::class);
        $this->app->bind(AiProviderInterface::class, ResilientAiProvider::class);
        $this->app->singleton(UncompromisedVerifier::class, fn ($app): NotPwnedVerifier => new NotPwnedVerifier(
            $app->make(HttpFactory::class),
            3
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $appUrl = trim((string) config('app.url', ''));
        if ($this->app->isProduction() && $appUrl !== '') {
            URL::forceRootUrl($appUrl);
        }

        $this->configureRateLimiters();

        Auth::provider('sandbox-eloquent', function ($app, array $config): SandboxUserProvider {
            return new SandboxUserProvider($app['hash'], $config['model']);
        });

        Paginator::useTailwind();

        Password::defaults(function () {
            return $this->app->isProduction()
                ? Password::min(10)->mixedCase()->numbers()->uncompromised()
                : Password::min(8);
        });

        Route::bind('subscription', function (string $value): Subscription {
            $user = auth()->user();
            if ($user !== null && $user->isSandbox()) {
                return app(SandboxSubscriptionStore::class)->findOrFail($user->id, (int) $value);
            }

            return Subscription::findOrFail($value);
        });

        Route::bind('category', function (string $value): Category {
            $user = auth()->user();
            if ($user !== null && $user->isSandbox()) {
                return app(SandboxCategoryStore::class)->findOrFail($user->id, (int) $value);
            }

            return Category::findOrFail($value);
        });

        Event::listen(Verified::class, function (Verified $event): void {
            if ($event->user instanceof User && $event->user->hasRealVerifiedEmail()) {
                $event->user->notify(new WelcomeNotification);
            }
        });
    }

    /**
     * Configure composite burst + hourly rate limiters for cost-sensitive AI endpoints.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('ai-concierge', function (Request $request): array {
            $ipBucket = IpNormalizer::securityBucket((string) $request->ip());

            return [
                Limit::perMinute(10)->by($ipBucket),
                Limit::perHour(60)->by(self::HOURLY_KEY_PREFIX.$ipBucket),
            ];
        });

        RateLimiter::for('ai-copilot', function (Request $request): array {
            $user = $request->user();
            $ipBucket = IpNormalizer::securityBucket((string) $request->ip());
            if ($user !== null && $user->isSandbox()) {
                $sandboxKey = 'sandbox:'.$ipBucket;

                return [
                    Limit::perMinute(6)->by($sandboxKey),
                    Limit::perHour(20)->by(self::HOURLY_KEY_PREFIX.$sandboxKey),
                ];
            }

            $identity = ($user !== null ? $user->id : 'guest').'|'.$ipBucket;

            return [
                Limit::perMinute(20)->by($identity),
                Limit::perHour(120)->by(self::HOURLY_KEY_PREFIX.$identity),
            ];
        });

        RateLimiter::for('ai-receipt-scan', function (Request $request): array {
            $user = $request->user();
            $ipBucket = IpNormalizer::securityBucket((string) $request->ip());
            if ($user !== null && $user->isSandbox()) {
                $sandboxKey = 'sandbox-scan:'.$ipBucket;

                return [
                    Limit::perMinute(5)->by($sandboxKey),
                    Limit::perHour(15)->by(self::HOURLY_KEY_PREFIX.$sandboxKey),
                ];
            }

            $identity = ($user !== null ? $user->id : 'guest').'|'.$ipBucket;

            return [
                Limit::perMinute(10)->by($identity),
                Limit::perHour(40)->by(self::HOURLY_KEY_PREFIX.$identity),
            ];
        });

        RateLimiter::for('authenticated-write', function (Request $request): array {
            $user = $request->user();
            $identity = ($user !== null ? $user->id : 'guest').'|'.IpNormalizer::securityBucket((string) $request->ip());

            return [
                Limit::perMinute(40)->by('write:'.$identity),
            ];
        });

        RateLimiter::for('web-public', function (Request $request): array {
            return [
                Limit::perMinute(120)->by('pub:'.IpNormalizer::securityBucket((string) $request->ip())),
            ];
        });

        RateLimiter::for('web-authenticated', function (Request $request): array {
            $user = $request->user();
            $identity = ($user !== null ? $user->id : 'guest').'|'.IpNormalizer::securityBucket((string) $request->ip());

            return [
                Limit::perMinute(180)->by('auth:'.$identity),
            ];
        });

        RateLimiter::for('demo-start', function (Request $request): array {
            return [
                Limit::perMinutes(10, 5)->by('demo:'.IpNormalizer::securityBucket((string) $request->ip())),
                Limit::perMinute(40)->by('demo:global'),
            ];
        });

        $this->configureAdminLoginRateLimiters();
    }

    /**
     * Strictly throttle and actively ban IPs that hammer the isolated administrator portal.
     */
    private function configureAdminLoginRateLimiters(): void
    {
        RateLimiter::for('admin-login-view', function (Request $request): Limit {
            return Limit::perMinute(15)
                ->by('admin-login-view:'.IpNormalizer::securityBucket((string) $request->ip()))
                ->response(function (Request $request) {
                    $banned = app(SecurityBanService::class)->recordMaliciousOffense(
                        $request,
                        'Automated hammering on isolated admin login page',
                        3
                    );

                    return $banned
                        ? response(self::MSG_PERMANENTLY_RESTRICTED, 403)
                        : response('Too Many Requests.', 429);
                });
        });

        RateLimiter::for('admin-login', function (Request $request): Limit {
            return Limit::perMinute(6)
                ->by('admin-login:'.IpNormalizer::securityBucket((string) $request->ip()))
                ->response(function (Request $request) {
                    app(SecurityBanService::class)->banActorFromRequest(
                        $request,
                        'Automated brute-force hammering on isolated admin login portal'
                    );

                    return response(self::MSG_PERMANENTLY_RESTRICTED, 403);
                });
        });
    }
}
