<?php

use App\Http\Controllers\PollController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {
    // Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/poll', [PollController::class, 'store']);
        Route::delete('/poll/{poll_id}', [PollController::class, 'destroy']);
    });

    // Admin & User
    Route::get('/poll', [PollController::class, 'index']);
    Route::get('/poll/{poll_id}', [PollController::class, 'show']);

    // Khusus User (Admin tidak boleh vote)
    Route::middleware('role:user')->group(function () {
        Route::post('/poll/{poll_id}/vote/{choice_id}', [PollController::class, 'vote']);
    });
});
