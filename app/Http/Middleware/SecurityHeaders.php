<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and attach enterprise security headers.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '0');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->user() !== null) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        $csp = "default-src 'self'; "
            ."script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com; "
            ."style-src 'self' 'unsafe-inline' https://challenges.cloudflare.com; "
            ."font-src 'self' data:; "
            ."img-src 'self' data: https://t2.gstatic.com https://icons.duckduckgo.com https://icon.horse; "
            ."connect-src 'self' https://challenges.cloudflare.com; "
            ."frame-src 'self' https://challenges.cloudflare.com blob:; "
            ."child-src 'self' https://challenges.cloudflare.com blob:; "
            ."worker-src 'self' blob:; "
            ."object-src 'none'; "
            ."manifest-src 'self'; "
            ."frame-ancestors 'self'; "
            ."base-uri 'self'; "
            ."form-action 'self';";

        $response->headers->set('Content-Security-Policy', $csp);
        $this->attachEarlyHintPreloads($request, $response);

        return $response;
    }

    /**
     * Emit RFC 8288 Link preload headers on HTML responses so Cloudflare Early Hints (103)
     * begins streaming critical CSS and icon fonts in parallel with origin PHP rendering.
     */
    private function attachEarlyHintPreloads(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->headers->has('Link')) {
            return;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (! str_contains($contentType, 'text/html')) {
            return;
        }

        $hints = [
            '</vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6>; rel=preload; as=font; type="font/woff2"; crossorigin',
            '</vendor/bootstrap-icons/bootstrap-icons.min.css?v=1.11.3>; rel=preload; as=style',
        ];

        try {
            $cssAsset = Vite::asset('resources/css/app.css');
            $cssPath = parse_url($cssAsset, PHP_URL_PATH);
            if (is_string($cssPath) && str_starts_with($cssPath, '/build/')) {
                array_unshift($hints, "<{$cssPath}>; rel=preload; as=style");
            }
        } catch (\Throwable) {
            // Skip Vite preload hint when manifest is unavailable (e.g. unit tests)
        }

        $response->headers->set('Link', implode(', ', $hints));
    }
}
