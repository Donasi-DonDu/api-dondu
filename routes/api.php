<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CampaignReviewController;
use App\Http\Controllers\Admin\FundraiserVerificationController as AdminFundraiserVerificationController;
use App\Http\Controllers\Admin\MasterDataManagementController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WithdrawalReviewController;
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
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CampaignCommentController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignItemRequirementController;
use App\Http\Controllers\CampaignLocationController;
use App\Http\Controllers\FundraiserDonationController;
use App\Http\Controllers\FundraiserVerificationController;
use App\Http\Controllers\ItemDonationController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MoneyDonationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PublicCampaignController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\UsageReportController;
use App\Http\Controllers\WithdrawalController;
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

// Password reset
Route::post('/forgot-password', ForgotPasswordController::class)->middleware('throttle:3,1');
Route::post('/forgot-password/resend-otp', ForgotPasswordController::class)->middleware('throttle:3,1');
Route::post('/forgot-password/verify-otp', ForgotPasswordVerifyOtpController::class)->middleware('throttle:10,1');
Route::post('/reset-password', ResetPasswordController::class)->middleware('throttle:5,1');

// Public Master Data & Campaign routes (no auth required)
Route::get('/master-data', MasterDataController::class)->middleware('throttle:60,1');
Route::get('/disbursements', [UsageReportController::class, 'publicDisbursements'])->middleware('throttle:60,1');
Route::post('/webhooks/payment-gateway', PaymentWebhookController::class)->middleware(['callback.token', 'throttle:60,1']);

Route::prefix('campaigns')->group(function () {
    Route::get('/', [PublicCampaignController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/{id}', [PublicCampaignController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
    Route::get('/{id}/comments', [CampaignCommentController::class, 'index'])->whereNumber('id')->middleware('throttle:60,1');
});

// Authenticated Campaign routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', LogoutController::class);
    Route::post('/uploads', UploadController::class)->middleware('throttle:20,1');

    Route::middleware('account.active')->group(function () {
        Route::post('/campaigns/{id}/comments', [CampaignCommentController::class, 'store'])->whereNumber('id')->middleware('throttle:30,1');
        Route::delete('/comments/{id}', [CampaignCommentController::class, 'destroy'])->whereNumber('id')->middleware('throttle:30,1');

        Route::get('/bookmarks', [BookmarkController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/bookmarks', [BookmarkController::class, 'store'])->middleware('throttle:30,1');
        Route::delete('/bookmarks/{campaignId}', [BookmarkController::class, 'destroy'])->whereNumber('campaignId')->middleware('throttle:30,1');

        Route::post('/item-donations', [ItemDonationController::class, 'store'])->middleware('throttle:30,1');
        Route::get('/item-donations/history', [ItemDonationController::class, 'history'])->middleware('throttle:60,1');
        Route::get('/item-donations/{id}', [ItemDonationController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
        Route::patch('/item-donations/{id}/cancel', [ItemDonationController::class, 'cancel'])->whereNumber('id')->middleware('throttle:20,1');

        Route::post('/money-donations', [MoneyDonationController::class, 'store'])->middleware('throttle:30,1');
        Route::get('/money-donations/history', [MoneyDonationController::class, 'history'])->middleware('throttle:60,1');
        Route::get('/money-donations/{id}', [MoneyDonationController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');

        Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:60,1');
        Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id')->middleware('throttle:30,1');
    });

    Route::prefix('fundraiser')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::get('/campaigns/{id}/donations', [FundraiserDonationController::class, 'index'])->whereNumber('id')->middleware('throttle:60,1');
        Route::put('/item-allocations/{id}/receive', [FundraiserDonationController::class, 'receive'])->whereNumber('id')->middleware('throttle:30,1');
        Route::put('/item-allocations/{id}/status', [FundraiserDonationController::class, 'updateStatus'])->whereNumber('id')->middleware('throttle:30,1');

        Route::get('/withdrawals', [WithdrawalController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/withdrawals', [WithdrawalController::class, 'store'])->middleware('throttle:20,1');
        Route::get('/campaigns/{id}/usage-reports', [UsageReportController::class, 'index'])->whereNumber('id')->middleware('throttle:60,1');
        Route::post('/campaigns/{id}/usage-reports', [UsageReportController::class, 'store'])->whereNumber('id')->middleware('throttle:20,1');
    });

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

        Route::scopeBindings()->group(function () {
            Route::get('/{campaign}/item-requirements', [CampaignItemRequirementController::class, 'index'])->whereNumber('campaign')->middleware('throttle:60,1');
            Route::post('/{campaign}/item-requirements', [CampaignItemRequirementController::class, 'store'])->whereNumber('campaign')->middleware('throttle:20,1');
            Route::get('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'show'])->whereNumber(['campaign', 'requirement'])->middleware('throttle:60,1');
            Route::put('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'update'])->whereNumber(['campaign', 'requirement'])->middleware('throttle:20,1');
            Route::delete('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'destroy'])->whereNumber(['campaign', 'requirement'])->middleware('throttle:20,1');

            Route::get('/{campaign}/locations', [CampaignLocationController::class, 'index'])->whereNumber('campaign')->middleware('throttle:60,1');
            Route::post('/{campaign}/locations', [CampaignLocationController::class, 'store'])->whereNumber('campaign')->middleware('throttle:20,1');
            Route::get('/{campaign}/locations/{location}', [CampaignLocationController::class, 'show'])->whereNumber(['campaign', 'location'])->middleware('throttle:60,1');
            Route::put('/{campaign}/locations/{location}', [CampaignLocationController::class, 'update'])->whereNumber(['campaign', 'location'])->middleware('throttle:20,1');
            Route::delete('/{campaign}/locations/{location}', [CampaignLocationController::class, 'destroy'])->whereNumber(['campaign', 'location'])->middleware('throttle:20,1');
        });
    });

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->middleware(['throttle:60,1', 'account.active']);
    Route::put('/profile', [ProfileController::class, 'update'])->middleware(['throttle:10,1', 'account.active']);
});

// Admin routes
Route::middleware(['auth:sanctum', 'account.active', 'admin'])->group(function () {
    Route::get('/admin/dashboard', AdminDashboardController::class)->middleware('throttle:60,1');

    Route::get('/admin/users', [UserManagementController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/admin/users/{id}', [UserManagementController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
    Route::put('/admin/users/{id}/status', [UserManagementController::class, 'updateStatus'])->whereNumber('id')->middleware('throttle:30,1');

    Route::get('/admin/campaign-categories', [MasterDataManagementController::class, 'indexCampaignCategories'])->middleware('throttle:60,1');
    Route::post('/admin/campaign-categories', [MasterDataManagementController::class, 'storeCampaignCategory'])->middleware('throttle:30,1');
    Route::put('/admin/campaign-categories/{id}', [MasterDataManagementController::class, 'updateCampaignCategory'])->whereNumber('id')->middleware('throttle:30,1');
    Route::delete('/admin/campaign-categories/{id}', [MasterDataManagementController::class, 'destroyCampaignCategory'])->whereNumber('id')->middleware('throttle:30,1');

    Route::get('/admin/item-categories', [MasterDataManagementController::class, 'indexItemCategories'])->middleware('throttle:60,1');
    Route::post('/admin/item-categories', [MasterDataManagementController::class, 'storeItemCategory'])->middleware('throttle:30,1');
    Route::put('/admin/item-categories/{id}', [MasterDataManagementController::class, 'updateItemCategory'])->whereNumber('id')->middleware('throttle:30,1');
    Route::delete('/admin/item-categories/{id}', [MasterDataManagementController::class, 'destroyItemCategory'])->whereNumber('id')->middleware('throttle:30,1');

    Route::get('/admin/locations', [MasterDataManagementController::class, 'indexLocations'])->middleware('throttle:60,1');
    Route::post('/admin/locations', [MasterDataManagementController::class, 'storeLocation'])->middleware('throttle:30,1');
    Route::put('/admin/locations/{id}', [MasterDataManagementController::class, 'updateLocation'])->whereNumber('id')->middleware('throttle:30,1');
    Route::delete('/admin/locations/{id}', [MasterDataManagementController::class, 'destroyLocation'])->whereNumber('id')->middleware('throttle:30,1');

    Route::get('/admin/item-donations', [MonitoringController::class, 'itemDonations'])->middleware('throttle:60,1');
    Route::get('/admin/money-donations', [MonitoringController::class, 'moneyDonations'])->middleware('throttle:60,1');
    Route::get('/admin/monitoring', [MonitoringController::class, 'monitoring'])->middleware('throttle:60,1');
    Route::get('/admin/payment-logs', [MonitoringController::class, 'paymentLogs'])->middleware('throttle:60,1');

    Route::get('/admin/notifications', [AdminNotificationController::class, 'index'])->middleware('throttle:60,1');
    Route::post('/admin/notifications', [AdminNotificationController::class, 'store'])->middleware('throttle:30,1');

    Route::get('/admin/settings', [SettingController::class, 'index'])->middleware('throttle:60,1');
    Route::put('/admin/settings', [SettingController::class, 'update'])->middleware('throttle:30,1');

    Route::get('/admin/fundraiser-verifications', [AdminFundraiserVerificationController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/admin/fundraiser-verifications/{id}', [AdminFundraiserVerificationController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
    Route::get('/admin/fundraiser-verifications/{id}/ktp', [AdminFundraiserVerificationController::class, 'ktp'])->whereNumber('id')->middleware('throttle:60,1');
    Route::post('/admin/fundraiser-verifications/{id}/approve', [AdminFundraiserVerificationController::class, 'approve'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/admin/fundraiser-verifications/{id}/reject', [AdminFundraiserVerificationController::class, 'reject'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/admin/fundraiser-verifications/{id}/revision', [AdminFundraiserVerificationController::class, 'revision'])->whereNumber('id')->middleware('throttle:30,1');

    Route::get('/admin/campaigns', [CampaignReviewController::class, 'index'])->middleware('throttle:60,1');
    Route::get('/admin/campaigns/{id}', [CampaignReviewController::class, 'show'])->whereNumber('id')->middleware('throttle:60,1');
    Route::post('/admin/campaigns/{id}/approve', [CampaignReviewController::class, 'approve'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/admin/campaigns/{id}/reject', [CampaignReviewController::class, 'reject'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/admin/campaigns/{id}/revision', [CampaignReviewController::class, 'revision'])->whereNumber('id')->middleware('throttle:30,1');

    Route::get('/admin/withdrawals', [WithdrawalReviewController::class, 'index'])->middleware('throttle:60,1');
    Route::put('/admin/withdrawals/{id}/verify', [WithdrawalReviewController::class, 'verify'])->whereNumber('id')->middleware('throttle:30,1');
});
