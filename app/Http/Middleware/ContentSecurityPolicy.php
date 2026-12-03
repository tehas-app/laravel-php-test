<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every script the built page loads is an external module and every style a
 * stylesheet, so nothing needs 'unsafe-inline'. The Vite dev server injects
 * inline scripts and serves from another port, so local stays without a CSP.
 */
class ContentSecurityPolicy
{
    public const POLICY = "default-src 'self'; script-src 'self'; style-src 'self'; ".
        "img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; ".
        "object-src 'none'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        return static::apply($next($request), $request);
    }

    /** Also used for answers rendered outside the pipeline, such as error pages. */
    public static function apply(Response $response, Request $request): Response
    {
        if (! app()->environment('local')) {
            $response->headers->set('Content-Security-Policy', static::POLICY);
        }

        return $response;
    }
}
