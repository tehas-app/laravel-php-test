<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Titles cap at 200 characters, so 32 KB is generous for anything that should
 * reach this app. PHP itself only limits form posts (post_max_size), so JSON
 * bodies need a limit of their own.
 */
class LimitRequestBody
{
    public const MAX_BYTES = 32 * 1024;

    public function handle(Request $request, Closure $next): Response
    {
        if (static::tooLarge($request)) {
            abort(413, 'Request body too large.');
        }

        return $next($request);
    }

    public static function tooLarge(Request $request): bool
    {
        // The declared length first, so a request can be refused before its
        // body is read; the buffered length catches what declares nothing.
        return (int) $request->headers->get('Content-Length', '0') > static::MAX_BYTES
            || strlen($request->getContent()) > static::MAX_BYTES;
    }
}
