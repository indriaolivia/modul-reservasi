<?php

use App\Http\Controllers\Api\KafeApiController;
use Illuminate\Support\Facades\Route;

Route::get('/kafe', [KafeApiController::class, 'index']);
Route::get('/kafe/{id}', [KafeApiController::class, 'show']);
