<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** The props every page gets. */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Error pages render before the session middleware has run.
            'status' => $request->hasSession() ? $request->session()->get('status') : null,
        ];
    }
}
