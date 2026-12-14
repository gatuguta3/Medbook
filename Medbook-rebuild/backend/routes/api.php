<?php

use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

Route::get('queue', [CustomerController::class, 'queue']);
Route::post('customers', [CustomerController::class, 'store']);
Route::patch('customers/{customer}/status', [CustomerController::class, 'updateStatus']);
