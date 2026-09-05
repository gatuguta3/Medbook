<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomerController;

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