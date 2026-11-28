<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CampaignReviewController;
use App\Http\Controllers\Admin\FundraiserVerificationController as AdminFundraiserVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ForgotPasswordVerifyOtpController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RegisterSendOtpController;
use App\Http\Controllers\Auth\RegisterVerifyOtpController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignItemAllocationController;
use App\Http\Controllers\CampaignItemDonationController;
use App\Http\Controllers\CampaignLocationController;
use App\Http\Controllers\FundraiserVerificationController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PublicCampaignController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

// Registration with OTP Flow
Route::post('/register/send-otp', RegisterSendOtpController::class)->middleware('throttle:3,1');
Route::post('/register/resend-otp', RegisterSendOtpController::class)->middleware('throttle:3,1');
Route::post('/register/verify-otp', RegisterVerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/register', RegisterController::class)->middleware('throttle:5,1');

// Auth
Route::post('/login', LoginController::class)->middleware('throttle:5,1');
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange'])->middleware('throttle:10,1');

// Password reset
Route::post('/forgot-password', ForgotPasswordController::class)->middleware('throttle:3,1');
Route::post('/forgot-password/resend-otp', ForgotPasswordController::class)->middleware('throttle:3,1');
Route::post('/forgot-password/verify-otp', ForgotPasswordVerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/reset-password', ResetPasswordController::class)->middleware('throttle:5,1');

// Public Master Data & Campaign routes (no auth required)
Route::get('/master-data', MasterDataController::class)->middleware('throttle:60,1');

Route::prefix('campaigns')->group(function () {
    Route::get('/', [PublicCampaignController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/{id}', [PublicCampaignController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
});

// Authenticated Campaign routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', LogoutController::class);
    Route::post('/uploads', UploadController::class)->middleware('throttle:20,1');

    Route::prefix('fundraiser-verification')->middleware('account.active')->group(function () {
        Route::get('/status', [FundraiserVerificationController::class, 'status']);
        Route::post('/', [FundraiserVerificationController::class, 'store']);
    });

    Route::prefix('my-campaigns')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::get('/', [CampaignController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/', [CampaignController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/{id}', [CampaignController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
        Route::get('/{id}/preview', [CampaignController::class, 'preview'])->whereNumber('id')->middleware('throttle:60,1');
        Route::put('/{id}', [CampaignController::class, 'update'])->whereNumber('id')->middleware('throttle:10,1');
        Route::post('/{id}/submit', [CampaignController::class, 'submit'])->whereNumber('id')->middleware('throttle:10,1');
        Route::delete('/{id}', [CampaignController::class, 'destroy'])->whereNumber('id')->middleware('throttle:10,1');

        Route::get('/{campaignId}/items', [CampaignItemDonationController::class, 'index'])->whereNumber('campaignId')->middleware('throttle:60,1');
        Route::post('/{campaignId}/items', [CampaignItemDonationController::class, 'store'])->whereNumber('campaignId')->middleware('throttle:20,1');
        Route::get('/{campaignId}/items/{itemId}', [CampaignItemDonationController::class, 'show'])->whereNumber(['campaignId', 'itemId'])->middleware('throttle:60,1');
        Route::put('/{campaignId}/items/{itemId}', [CampaignItemDonationController::class, 'update'])->whereNumber(['campaignId', 'itemId'])->middleware('throttle:20,1');
        Route::delete('/{campaignId}/items/{itemId}', [CampaignItemDonationController::class, 'destroy'])->whereNumber(['campaignId', 'itemId'])->middleware('throttle:20,1');

        Route::get('/{campaignId}/locations', [CampaignLocationController::class, 'index'])->whereNumber('campaignId')->middleware('throttle:60,1');
        Route::post('/{campaignId}/locations', [CampaignLocationController::class, 'store'])->whereNumber('campaignId')->middleware('throttle:20,1');
        Route::get('/{campaignId}/locations/{locationId}', [CampaignLocationController::class, 'show'])->whereNumber(['campaignId', 'locationId'])->middleware('throttle:60,1');
        Route::put('/{campaignId}/locations/{locationId}', [CampaignLocationController::class, 'update'])->whereNumber(['campaignId', 'locationId'])->middleware('throttle:20,1');
        Route::delete('/{campaignId}/locations/{locationId}', [CampaignLocationController::class, 'destroy'])->whereNumber(['campaignId', 'locationId'])->middleware('throttle:20,1');

        Route::get('/{campaignId}/locations/{locationId}/allocations', [CampaignItemAllocationController::class, 'index'])->whereNumber(['campaignId', 'locationId'])->middleware('throttle:60,1');
        Route::post('/{campaignId}/locations/{locationId}/allocations', [CampaignItemAllocationController::class, 'store'])->whereNumber(['campaignId', 'locationId'])->middleware('throttle:20,1');
        Route::put('/{campaignId}/locations/{locationId}/allocations/{allocationId}', [CampaignItemAllocationController::class, 'update'])->whereNumber(['campaignId', 'locationId', 'allocationId'])->middleware('throttle:20,1');
        Route::delete('/{campaignId}/locations/{locationId}/allocations/{allocationId}', [CampaignItemAllocationController::class, 'destroy'])->whereNumber(['campaignId', 'locationId', 'allocationId'])->middleware('throttle:20,1');
    });

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->middleware(['throttle:60,1', 'account.active']);
    Route::put('/profile', [ProfileController::class, 'update'])->middleware(['throttle:10,1', 'account.active']);
});

// Admin routes
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/admin/dashboard', AdminDashboardController::class)->middleware('throttle:60,1');

    Route::get('/admin/fundraiser-verifications', [AdminFundraiserVerificationController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/admin/fundraiser-verifications/{id}', [AdminFundraiserVerificationController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
    Route::get('/admin/fundraiser-verifications/{id}/ktp', [AdminFundraiserVerificationController::class, 'ktp'])->whereNumber('id')->middleware(['account.active', 'throttle:60,1']);
    Route::post('/admin/fundraiser-verifications/{id}/approve', [AdminFundraiserVerificationController::class, 'approve'])->whereNumber('id')->middleware('throttle:20,1');
    Route::post('/admin/fundraiser-verifications/{id}/reject', [AdminFundraiserVerificationController::class, 'reject'])->whereNumber('id')->middleware('throttle:20,1');
    Route::post('/admin/fundraiser-verifications/{id}/revision', [AdminFundraiserVerificationController::class, 'revision'])->whereNumber('id')->middleware('throttle:20,1');

    Route::get('/admin/campaigns', [CampaignReviewController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/admin/campaigns/{id}', [CampaignReviewController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
    Route::post('/admin/campaigns/{id}/approve', [CampaignReviewController::class, 'approve'])->whereNumber('id')->middleware('throttle:20,1');
    Route::post('/admin/campaigns/{id}/reject', [CampaignReviewController::class, 'reject'])->whereNumber('id')->middleware('throttle:20,1');
    Route::post('/admin/campaigns/{id}/revision', [CampaignReviewController::class, 'revision'])->whereNumber('id')->middleware('throttle:20,1');
});
