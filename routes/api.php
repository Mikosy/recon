<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BatchController;
use Illuminate\Support\Facades\Route;

// Public: get a token (max 10 attempts per minute)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/batches', [BatchController::class, 'index']);
    Route::get('/batches/{batch}', [BatchController::class, 'show']);

    // The settlement engine sends a batch (created, or updated if the batch_no exists)
    Route::post('/batches', [BatchController::class, 'store']);
});