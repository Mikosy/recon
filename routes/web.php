<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BatchController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/batches');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
    Route::get('/batches/{batch}', [BatchController::class, 'show'])->name('batches.show');
    Route::post('/batches/{batch}/upload', [BatchController::class, 'upload'])->name('batches.upload');
    Route::post('/batches/{batch}/review', [BatchController::class, 'review'])->name('batches.review');
    Route::delete('/batches/{batch}/review', [BatchController::class, 'reopen'])->name('batches.reopen');
});