<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequestId;
use App\Http\Requests\StoreTodo;
use App\Models\Todo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodosController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Todos', [
            'todos' => Todo::list(),
            'requestId' => $request->header(RequestId::HEADER),
        ]);
    }

    /** The form's real target, so adding works with JavaScript disabled. */
    public function store(StoreTodo $request): RedirectResponse
    {
        $request->insert();

        return response()->redirectTo('/', 303);
    }
}
