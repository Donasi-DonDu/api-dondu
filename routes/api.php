<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerifyOtpController;
use Illuminate\Support\Facades\Route;

Route::post('/register', RegisterController::class);
Route::post('/login', LoginController::class);

Route::post('/forgot-password', ForgotPasswordController::class)->middleware('throttle:5,1');
Route::post('/forgot-password/resend-otp', ForgotPasswordController::class)->middleware('throttle:5,1');
Route::post('/forgot-password/verify-otp', VerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/reset-password', ResetPasswordController::class)->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', LogoutController::class);
});
