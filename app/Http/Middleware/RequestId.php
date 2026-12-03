<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel PHP has no request id of its own, so this is the whole thing: one id
 * per request, echoed on the answer and shown in the page footer.
 */
class RequestId
{
    public const HEADER = 'X-Request-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set(self::HEADER, static::id($request));

        $response = $next($request);
        static::apply($response, $request);

        return $response;
    }

    /**
     * Echo an inbound id when it is safe to put back on a response and into the
     * page; generate one otherwise.
     */
    public static function id(Request $request): string
    {
        $inbound = (string) $request->headers->get(self::HEADER);

        return preg_match('/^[A-Za-z0-9._~-]{1,64}$/', $inbound) === 1
            ? $inbound
            : (string) Str::uuid();
    }

    public static function apply(Response $response, Request $request): void
    {
        $response->headers->set(self::HEADER, static::id($request));
    }
}
