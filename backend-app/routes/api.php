<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\QueueController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::apiResource('customers', CustomerController::class);

// Or with specific routes
// Route::get('/customers', [CustomerController::class, 'index']);
// Route::post('/customers', [CustomerController::class, 'store']);
// Route::get('/customers/{customer}', [CustomerController::class, 'show']);
// Route::put('/customers/{customer}', [CustomerController::class, 'update']);
// Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);

// Queue management routes
Route::prefix('queue')->group(function () {
    Route::get('/', [QueueController::class, 'index']);
    Route::post('/', [QueueController::class, 'store']);
    Route::get('/stats', [QueueController::class, 'getStats']);
    Route::get('/next', [QueueController::class, 'getNext']);
    Route::post('/serve-next', [QueueController::class, 'serveNext']);
    Route::post('/complete-current', [QueueController::class, 'completeCurrent']);
    Route::post('/refresh', [QueueController::class, 'refreshQueue']);
    Route::get('/{id}', [QueueController::class, 'show']);
    Route::put('/{id}', [QueueController::class, 'update']);
    Route::patch('/{id}', [QueueController::class, 'update']);
    Route::delete('/{id}', [QueueController::class, 'destroy']);
});