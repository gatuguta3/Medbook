<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\CustomerController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Customer routes
Route::apiResource('customers', CustomerController::class);

// Queue routes
Route::prefix('queue')->group(function () {
    Route::get('/', [QueueController::class, 'index']);
    Route::patch('/serve-next', [QueueController::class, 'serveNext']);
    Route::post('/complete-current', [QueueController::class, 'completeCurrent']);
    Route::post('/refresh', [QueueController::class, 'refreshQueue']);
    Route::get('/stats', [QueueController::class, 'getStats']);
    Route::get('/{id}', [QueueController::class, 'show']);
    Route::put('/{id}', [QueueController::class, 'update']);
    Route::patch('/{id}', [QueueController::class, 'update']);
    Route::delete('/{id}', [QueueController::class, 'destroy']);
});