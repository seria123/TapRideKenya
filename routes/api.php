<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DarajaCallbackController;
use App\Http\Controllers\Api\DarajaHealthController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\TapController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/daraja/callback', [DarajaCallbackController::class, 'handle']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/tap/issue', [TapController::class, 'issue']);
    Route::post('/tap/consume', [TapController::class, 'consume']);

    Route::post('/payments', [PaymentController::class, 'initiate']);
    Route::get('/payments/{reference}', [PaymentController::class, 'status']);
    Route::get('/daraja/test', [DarajaHealthController::class, 'test']);
});
