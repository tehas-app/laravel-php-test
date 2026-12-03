<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTodo;
use App\Models\Todo;
use Illuminate\Http\JsonResponse;

class Todos extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['todos' => Todo::list()]);
    }

    public function store(StoreTodo $request): JsonResponse
    {
        return response()->json(['todo' => $request->insert()], 201);
    }

    public function destroy(Todo $todo): JsonResponse
    {
        $todo->delete();

        return response()->json(['ok' => true]);
    }
}
