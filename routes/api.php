<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ForgotPasswordVerifyOtpController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterCompleteController;
use App\Http\Controllers\Auth\RegisterEmailController;
use App\Http\Controllers\Auth\RegisterVerifyOtpController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

// Registration flow (3 steps)
Route::post('/register/email', RegisterEmailController::class)->middleware('throttle:10,1');
Route::post('/register/verify-otp', RegisterVerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/register/complete', RegisterCompleteController::class)->middleware('throttle:5,1');

// Auth
Route::post('/login', LoginController::class)->middleware('throttle:5,1');

// Password reset
Route::post('/forgot-password', ForgotPasswordController::class)->middleware('throttle:5,1');
Route::post('/forgot-password/resend-otp', ForgotPasswordController::class)->middleware('throttle:5,1');
Route::post('/forgot-password/verify-otp', ForgotPasswordVerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/reset-password', ResetPasswordController::class)->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', LogoutController::class);
});
