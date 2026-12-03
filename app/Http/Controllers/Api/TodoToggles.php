<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\JsonResponse;

class TodoToggles extends Controller
{
    /** Flip one todo's done flag; the client sends no body. */
    public function toggle(Todo $todo): JsonResponse
    {
        $todo->update(['done' => ! $todo->done]);

        return response()->json(['todo' => $todo]);
    }
}
