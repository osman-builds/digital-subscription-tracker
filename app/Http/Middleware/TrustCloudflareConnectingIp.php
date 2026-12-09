<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\CloudflareProxies;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a request arrives directly from a verified Cloudflare edge CIDR and carries
 * Cloudflare's authoritative CF-Connecting-IP header, normalize X-Forwarded-For to that
 * single IP so intermediate Cloudflare hops cannot spoof client IPs.
 */
class TrustCloudflareConnectingIp
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $remoteAddr = trim((string) $request->server->get('REMOTE_ADDR', ''));

        if ($remoteAddr !== '' && IpUtils::checkIp($remoteAddr, CloudflareProxies::edgeCidrs())) {
            $connectingIp = trim((string) $request->headers->get('CF-Connecting-IP', ''));
            if ($connectingIp !== '' && filter_var($connectingIp, FILTER_VALIDATE_IP) !== false) {
                $request->headers->set('X-Forwarded-For', $connectingIp);
                $request->server->set('HTTP_X_FORWARDED_FOR', $connectingIp);
            }
        }

        return $next($request);
    }
}
