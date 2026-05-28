<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;

// مسار تسجيل الدخول (لا يحتاج إلى حماية Sanctum لأنه نقطة الدخول)
Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

// حماية مسارات الحسابات باستخدام Sanctum بحيث لا يدخلها إلا مستخدم مسجل الدخول
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('accounts/sync', [AccountController::class, 'sync']);
    // سيقوم بإنشاء جميع المسارات (index, store, update, destroy) تلقائياً
    Route::apiResource('accounts', AccountController::class);
});