<?php

namespace App\Providers;

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\ResponseHeaders;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // An answer rendered outside the pipeline never reaches the global
        // middleware, so the headers are applied here too, and a page that
        // answered an error renders like any other page.
        Inertia::handleExceptionsUsing(fn (ExceptionResponse $exception): Response => $this->harden(
            $this->body($exception),
            $exception->request,
        ));
    }

    /**
     * The api always answers with JSON and a redirect is already the answer
     * Laravel shaped (a failed form post, for instance). Everything else is a
     * page, and gets the page's own component.
     */
    private function body(ExceptionResponse $exception): Response
    {
        $request = $exception->request;

        if ($request->is('api/*') || $request->expectsJson() || $exception->response->isRedirect()) {
            return $exception->response;
        }

        $status = $exception->statusCode();

        return $exception->render('Error', [
            'error' => [
                'status' => $status,
                'message' => Response::$statusTexts[$status] ?? 'Error',
            ],
        ])->withSharedData()->toResponse($request);
    }

    private function harden(Response $response, Request $request): Response
    {
        RequestId::apply($response, $request);
        ResponseHeaders::apply($response, $request);
        ContentSecurityPolicy::apply($response, $request);

        return $response;
    }
}
