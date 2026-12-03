<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the stateless `api` group. It has no session and so no CSRF check.
 * With no cookies there's nothing for a forged request to ride on, but a page
 * on another site can still drive a visitor's browser into changing the list:
 * POST /api/todos/{id} carries no body and gets no preflight. So writes must
 * come from our own pages.
 */
class CrossSiteWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if (static::isWrite($request->method()) && static::isCrossSite($request)) {
            abort(403, 'Cross-site request');
        }

        return $next($request);
    }

    public static function isWrite(string $method): bool
    {
        return in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    public static function isCrossSite(Request $request): bool
    {
        // "none" is a typed URL or a bookmark. "same-site" is a neighbouring
        // subdomain, which still isn't us.
        if (($site = $request->headers->get('Sec-Fetch-Site')) !== null) {
            return $site !== 'same-origin' && $site !== 'none';
        }

        // Hosts rather than whole origins, since a TLS-terminating proxy leaves
        // the app on http while the browser says https. A client sending
        // neither header, such as curl, isn't a browser being steered.
        $origin = (string) $request->headers->get('Origin');

        return $origin !== '' && static::isForeignOrigin($origin, $request->getHost());
    }

    /** "null" comes from a sandboxed frame or a cross-site redirect, and has no host to match. */
    public static function isForeignOrigin(string $origin, string $host): bool
    {
        $scheme = strpos($origin, '://');

        return $scheme === false || substr($origin, $scheme + 3) !== $host;
    }
}
