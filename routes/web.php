<?php

use App\Http\Controllers\TodosController;
use App\Http\Middleware\LimitRequestBody;
use Illuminate\Support\Facades\Route;

Route::get('/', [TodosController::class, 'index']);

Route::post('/', [TodosController::class, 'store'])->middleware(LimitRequestBody::class);
