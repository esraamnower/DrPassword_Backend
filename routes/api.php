<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// نقاط الدخول: لا تحتاج Sanctum لكنها محدودة المحاولات (انظر AppServiceProvider)
Route::middleware('throttle:auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
});

// المسارات المحمية: لا يدخلها إلا مستخدم يملك توكن صالح
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('accounts/sync', [AccountController::class, 'sync']);
    Route::apiResource('accounts', AccountController::class)->except('show');
});
