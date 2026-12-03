<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Todo;
use Illuminate\Http\JsonResponse;

class CompletedTodos extends Controller
{
    /** Clear the finished lines and leave the rest. */
    public function destroy(): JsonResponse
    {
        return response()->json(['cleared' => Todo::clearCompleted()]);
    }
}
