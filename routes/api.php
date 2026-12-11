<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CampaignReviewController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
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
use App\Http\Controllers\Auth\RefreshTokenController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RegisterSendOtpController;
use App\Http\Controllers\Auth\RegisterVerifyOtpController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CampaignCommentController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignItemRequirementController;
use App\Http\Controllers\CampaignLocationController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DonationHistoryController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\FundraiserDonationController;
use App\Http\Controllers\FundraiserVerificationController;
use App\Http\Controllers\FundraiserVerificationOtpController;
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

/*
|--------------------------------------------------------------------------
| Public Authentication
|--------------------------------------------------------------------------
| Registration, login, social authentication, and password recovery.
*/

// Registration with OTP flow.
Route::post('/register/send-otp', RegisterSendOtpController::class);
Route::post('/register/resend-otp', RegisterSendOtpController::class);
Route::post('/register/verify-otp', RegisterVerifyOtpController::class);
Route::post('/register', RegisterController::class);

// Login, token refresh, and Google authentication.
Route::post('/login', LoginController::class);
Route::post('/auth/refresh', RefreshTokenController::class);
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange']);

// Password reset with OTP flow.
Route::post('/forgot-password', ForgotPasswordController::class);
Route::post('/forgot-password/resend-otp', ForgotPasswordController::class);
Route::post('/forgot-password/verify-otp', ForgotPasswordVerifyOtpController::class);
Route::post('/reset-password', ResetPasswordController::class);

/*
|--------------------------------------------------------------------------
| Public Data and Campaigns
|--------------------------------------------------------------------------
| Endpoints below can be accessed without authentication.
*/

// Public master data, FAQs, transparency data, and payment gateway callback.
Route::get('/master-data', MasterDataController::class);
Route::get('/faqs', [FaqController::class, 'index']);
Route::get('/disbursements', [UsageReportController::class, 'publicDisbursements']);
Route::post('/webhooks/payment-gateway', PaymentWebhookController::class)->middleware('callback.token');

Route::prefix('campaigns')->group(function () {
    Route::get('/', [PublicCampaignController::class, 'index']);
    Route::get('/{id}', [PublicCampaignController::class, 'show'])->whereNumber('id');
    Route::get('/{id}/comments', [CampaignCommentController::class, 'index'])->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| Authenticated User APIs
|--------------------------------------------------------------------------
| Shared authentication middleware. The account.active middleware is added
| only to actions that require an active account.
*/
Route::middleware(['auth:sanctum', 'access.token'])->group(function () {
    // Session and file upload.
    Route::post('/logout', LogoutController::class);
    Route::post('/uploads', UploadController::class);

    Route::middleware('account.active')->group(function () {
        // Campaign questions and answers.
        Route::post('/campaigns/{id}/comments', [CampaignCommentController::class, 'store'])->whereNumber('id');
        Route::delete('/comments/{id}', [CampaignCommentController::class, 'destroy'])->whereNumber('id');

        // Private campaign conversations.
        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::post('/campaigns/{campaignId}/conversations', [ConversationController::class, 'start'])->whereNumber('campaignId');
        Route::get('/conversations/{id}/messages', [ConversationController::class, 'messages'])->whereNumber('id');
        Route::post('/conversations/{id}/messages', [ConversationController::class, 'storeMessage'])->whereNumber('id');
        Route::put('/conversations/{id}/read', [ConversationController::class, 'markRead'])->whereNumber('id');
        Route::put('/conversations/{id}/favorite', [ConversationController::class, 'favorite'])->whereNumber('id');
        Route::delete('/conversations/{id}', [ConversationController::class, 'archive'])->whereNumber('id');

        // Bookmarked campaigns.
        Route::get('/bookmarks', [BookmarkController::class, 'index']);
        Route::post('/bookmarks', [BookmarkController::class, 'store']);
        Route::delete('/bookmarks/{campaignId}', [BookmarkController::class, 'destroy'])->whereNumber('campaignId');

        // Item donations.
        Route::post('/item-donations', [ItemDonationController::class, 'store']);
        Route::get('/item-donations/history', [ItemDonationController::class, 'history']);
        Route::get('/item-donations/{id}', [ItemDonationController::class, 'show'])->whereNumber('id');
        Route::patch('/item-donations/{id}/cancel', [ItemDonationController::class, 'cancel'])->whereNumber('id');

        // Combined donation history.
        Route::get('/donations/history', [DonationHistoryController::class, 'index']);

        // Money donations.
        Route::post('/money-donations', [MoneyDonationController::class, 'store']);
        Route::get('/money-donations/history', [MoneyDonationController::class, 'history']);
        Route::get('/money-donations/{id}', [MoneyDonationController::class, 'show'])->whereNumber('id');

        // User notifications.
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');
    });

    // Fundraiser donation monitoring, withdrawals, and transparency reports.
    Route::prefix('fundraiser')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::get('/campaigns/{id}/donations', [FundraiserDonationController::class, 'index'])->whereNumber('id');
        Route::put('/item-allocations/{id}/receive', [FundraiserDonationController::class, 'receive'])->whereNumber('id');
        Route::put('/item-allocations/{id}/status', [FundraiserDonationController::class, 'updateStatus'])->whereNumber('id');

        Route::get('/withdrawals', [WithdrawalController::class, 'index']);
        Route::post('/withdrawals', [WithdrawalController::class, 'store']);
        Route::get('/campaigns/{id}/usage-reports', [UsageReportController::class, 'index'])->whereNumber('id');
        Route::post('/campaigns/{id}/usage-reports', [UsageReportController::class, 'store'])->whereNumber('id');
    });

    // Fundraiser verification application.
    Route::prefix('fundraiser-verification')->middleware('account.active')->group(function () {
        Route::get('/status', [FundraiserVerificationController::class, 'status']);
        Route::post('/send-otp', [FundraiserVerificationOtpController::class, 'send']);
        Route::post('/resend-otp', [FundraiserVerificationOtpController::class, 'send']);
        Route::post('/verify-otp', [FundraiserVerificationOtpController::class, 'verify']);
        Route::post('/', [FundraiserVerificationController::class, 'store']);
    });

    Route::prefix('fundraiser-verifications')->middleware('account.active')->group(function () {
        Route::post('/', [FundraiserVerificationController::class, 'storeAutomated']);
        Route::get('/me', [FundraiserVerificationController::class, 'me']);
    });

    // Campaign management for approved fundraisers.
    Route::prefix('my-campaigns')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::get('/', [CampaignController::class, 'index']);
        Route::post('/', [CampaignController::class, 'store']);
        Route::get('/{id}', [CampaignController::class, 'show'])->whereNumber('id');
        Route::get('/{id}/preview', [CampaignController::class, 'preview'])->whereNumber('id');
        Route::put('/{id}', [CampaignController::class, 'update'])->whereNumber('id');
        Route::post('/{id}/submit', [CampaignController::class, 'submit'])->whereNumber('id');
        Route::delete('/{id}', [CampaignController::class, 'destroy'])->whereNumber('id');

        Route::scopeBindings()->group(function () {
            Route::get('/{campaign}/item-requirements', [CampaignItemRequirementController::class, 'index'])->whereNumber('campaign');
            Route::post('/{campaign}/item-requirements', [CampaignItemRequirementController::class, 'store'])->whereNumber('campaign');
            Route::put('/{campaign}/item-requirements/sync', [CampaignItemRequirementController::class, 'sync'])->whereNumber('campaign');
            Route::get('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'show'])->whereNumber(['campaign', 'requirement']);
            Route::put('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'update'])->whereNumber(['campaign', 'requirement']);
            Route::delete('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'destroy'])->whereNumber(['campaign', 'requirement']);

            Route::get('/{campaign}/locations', [CampaignLocationController::class, 'index'])->whereNumber('campaign');
            Route::post('/{campaign}/locations', [CampaignLocationController::class, 'store'])->whereNumber('campaign');
            Route::get('/{campaign}/locations/{location}', [CampaignLocationController::class, 'show'])->whereNumber(['campaign', 'location']);
            Route::put('/{campaign}/locations/{location}', [CampaignLocationController::class, 'update'])->whereNumber(['campaign', 'location']);
            Route::delete('/{campaign}/locations/{location}', [CampaignLocationController::class, 'destroy'])->whereNumber(['campaign', 'location']);
        });
    });

    // Authenticated user profile.
    Route::get('/profile', [ProfileController::class, 'show'])->middleware('account.active');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('account.active');
    Route::get('/profile/notification-preferences', [ProfileController::class, 'showNotificationPreferences'])->middleware('account.active');
    Route::put('/profile/notification-preferences', [ProfileController::class, 'updateNotificationPreferences'])->middleware('account.active');
});

/*
|--------------------------------------------------------------------------
| Admin APIs
|--------------------------------------------------------------------------
| All routes in this group require an authenticated, active administrator.
*/
Route::prefix('admin')->middleware(['auth:sanctum', 'access.token', 'account.active', 'admin'])->group(function () {
    // Dashboard metrics.
    Route::get('/dashboard', AdminDashboardController::class);

    // User management.
    Route::get('/users', [UserManagementController::class, 'index']);
    Route::get('/users/{id}', [UserManagementController::class, 'show'])->whereNumber('id');
    Route::put('/users/{id}/status', [UserManagementController::class, 'updateStatus'])->whereNumber('id');

    // Campaign category master data.
    Route::get('/campaign-categories', [MasterDataManagementController::class, 'indexCampaignCategories']);
    Route::post('/campaign-categories', [MasterDataManagementController::class, 'storeCampaignCategory']);
    Route::put('/campaign-categories/{id}', [MasterDataManagementController::class, 'updateCampaignCategory'])->whereNumber('id');
    Route::delete('/campaign-categories/{id}', [MasterDataManagementController::class, 'destroyCampaignCategory'])->whereNumber('id');

    // Item category master data.
    Route::get('/item-categories', [MasterDataManagementController::class, 'indexItemCategories']);
    Route::post('/item-categories', [MasterDataManagementController::class, 'storeItemCategory']);
    Route::put('/item-categories/{id}', [MasterDataManagementController::class, 'updateItemCategory'])->whereNumber('id');
    Route::delete('/item-categories/{id}', [MasterDataManagementController::class, 'destroyItemCategory'])->whereNumber('id');

    // Location master data.
    Route::get('/locations', [MasterDataManagementController::class, 'indexLocations']);
    Route::post('/locations', [MasterDataManagementController::class, 'storeLocation']);
    Route::put('/locations/{id}', [MasterDataManagementController::class, 'updateLocation'])->whereNumber('id');
    Route::delete('/locations/{id}', [MasterDataManagementController::class, 'destroyLocation'])->whereNumber('id');

    // Donation and payment monitoring.
    Route::get('/item-donations', [MonitoringController::class, 'itemDonations']);
    Route::get('/money-donations', [MonitoringController::class, 'moneyDonations']);
    Route::get('/monitoring', [MonitoringController::class, 'monitoring']);
    Route::get('/payment-logs', [MonitoringController::class, 'paymentLogs']);

    // Platform notifications.
    Route::get('/notifications', [AdminNotificationController::class, 'index']);
    Route::post('/notifications', [AdminNotificationController::class, 'store']);

    // Platform settings.
    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings', [SettingController::class, 'update']);

    // FAQ management.
    Route::get('/faqs', [AdminFaqController::class, 'index']);
    Route::post('/faqs', [AdminFaqController::class, 'store']);
    Route::get('/faqs/{id}', [AdminFaqController::class, 'show'])->whereNumber('id');
    Route::put('/faqs/{id}', [AdminFaqController::class, 'update'])->whereNumber('id');
    Route::delete('/faqs/{id}', [AdminFaqController::class, 'destroy'])->whereNumber('id');

    // Fundraiser verification queue.
    Route::get('/fundraiser-verifications', [AdminFundraiserVerificationController::class, 'index']);
    Route::get('/fundraiser-verifications/{id}', [AdminFundraiserVerificationController::class, 'show'])->whereNumber('id');
    Route::get('/fundraiser-verifications/{id}/ktp', [AdminFundraiserVerificationController::class, 'ktp'])->whereNumber('id');
    Route::post('/fundraiser-verifications/{id}/approve', [AdminFundraiserVerificationController::class, 'approve'])->whereNumber('id');
    Route::post('/fundraiser-verifications/{id}/reject', [AdminFundraiserVerificationController::class, 'rejectAutomated'])->whereNumber('id');
    Route::post('/fundraiser-verifications/{id}/reject-automated', [AdminFundraiserVerificationController::class, 'rejectAutomated'])->whereNumber('id');
    Route::post('/fundraiser-verifications/{id}/revision', [AdminFundraiserVerificationController::class, 'revision'])->whereNumber('id');

    // Campaign verification queue.
    Route::get('/campaigns', [CampaignReviewController::class, 'index']);
    Route::get('/campaigns/{id}', [CampaignReviewController::class, 'show'])->whereNumber('id');
    Route::post('/campaigns/{id}/approve', [CampaignReviewController::class, 'approve'])->whereNumber('id');
    Route::post('/campaigns/{id}/reject', [CampaignReviewController::class, 'reject'])->whereNumber('id');
    Route::post('/campaigns/{id}/revision', [CampaignReviewController::class, 'revision'])->whereNumber('id');

    // Withdrawal verification queue.
    Route::get('/withdrawals', [WithdrawalReviewController::class, 'index']);
    Route::put('/withdrawals/{id}/verify', [WithdrawalReviewController::class, 'verify'])->whereNumber('id');
});
