<?php

use App\Http\Controllers\Api\CompletedTodos;
use App\Http\Controllers\Api\Todos;
use App\Http\Controllers\Api\TodoToggles;
use Illuminate\Support\Facades\Route;

Route::get('/todos', [Todos::class, 'index']);
Route::post('/todos', [Todos::class, 'store']);
Route::delete('/todos', [CompletedTodos::class, 'destroy']);
Route::post('/todos/{todo}', [TodoToggles::class, 'toggle']);
Route::delete('/todos/{todo}', [Todos::class, 'destroy']);
