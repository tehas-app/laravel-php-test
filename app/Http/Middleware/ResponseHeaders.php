<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The hardening headers fu-todo set by hand.
 */
class ResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        return static::apply($next($request), $request);
    }

    /** Also used for answers rendered outside the pipeline, such as error pages. */
    public static function apply(Response $response, Request $request): Response
    {
        foreach ([
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ] as $header => $value) {
            if (! $response->headers->has($header)) {
                $response->headers->set($header, $value);
            }
        }

        // Pages that answered may be cached; anything a browser should never
        // keep—API answers and error pages—says so.
        if ($request->is('api/*') || $response->getStatusCode() >= 400) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
