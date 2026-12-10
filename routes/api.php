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
Route::post('/register/send-otp', RegisterSendOtpController::class);#->middleware('throttle:3,1');
Route::post('/register/resend-otp', RegisterSendOtpController::class);#->middleware('throttle:3,1');
Route::post('/register/verify-otp', RegisterVerifyOtpController::class);#->middleware('throttle:10,1');
Route::post('/register', RegisterController::class);#->middleware('throttle:5,1');

// Login and Google authentication.
Route::post('/login', LoginController::class);#->middleware('throttle:5,1');
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange']);#->middleware('throttle:10,1');

// Password reset with OTP flow.
Route::post('/forgot-password', ForgotPasswordController::class);#->middleware('throttle:3,1');
Route::post('/forgot-password/resend-otp', ForgotPasswordController::class);#->middleware('throttle:3,1');
Route::post('/forgot-password/verify-otp', ForgotPasswordVerifyOtpController::class);#->middleware('throttle:10,1');
Route::post('/reset-password', ResetPasswordController::class);#->middleware('throttle:5,1');

/*
|--------------------------------------------------------------------------
| Public Data and Campaigns
|--------------------------------------------------------------------------
| Endpoints below can be accessed without authentication.
*/

// Public master data, FAQs, transparency data, and payment gateway callback.
Route::get('/master-data', MasterDataController::class);#->middleware('throttle:60,1');
Route::get('/faqs', [FaqController::class, 'index']);#->middleware('throttle:60,1');
Route::get('/disbursements', [UsageReportController::class, 'publicDisbursements']);#->middleware('throttle:60,1');
Route::post('/webhooks/payment-gateway', PaymentWebhookController::class)->middleware(['call;#back.token', 'throttle:60,1']);

Route::prefix('campaigns')->group(function () {
    Route::get('/', [PublicCampaignController::class, 'index']);#->middleware('throttle:60,1');
    Route::get('/{id}', [PublicCampaignController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
    Route::get('/{id}/comments', [CampaignCommentController::class, 'index'])->whereNumber('id');#->middleware('throttle:60,1');
});

/*
|--------------------------------------------------------------------------
| Authenticated User APIs
|--------------------------------------------------------------------------
| Shared authentication middleware. The account.active middleware is added
| only to actions that require an active account.
*/
Route::middleware('auth:sanctum')->group(function () {
    // Session and file upload.
    Route::post('/logout', LogoutController::class);
    Route::post('/uploads', UploadController::class);#->middleware('throttle:20,1');

    Route::middleware('account.active')->group(function () {
        // Campaign questions and answers.
        Route::post('/campaigns/{id}/comments', [CampaignCommentController::class, 'store'])->whereNumber('id');#->middleware('throttle:30,1');
        Route::delete('/comments/{id}', [CampaignCommentController::class, 'destroy'])->whereNumber('id');#->middleware('throttle:30,1');

        // Private campaign conversations.
        Route::get('/conversations', [ConversationController::class, 'index']);#->middleware('throttle:60,1');
        Route::post('/campaigns/{campaignId}/conversations', [ConversationController::class, 'start'])->whereNumber('campaignId');#->middleware('throttle:20,1');
        Route::get('/conversations/{id}/messages', [ConversationController::class, 'messages'])->whereNumber('id');#->middleware('throttle:60,1');
        Route::post('/conversations/{id}/messages', [ConversationController::class, 'storeMessage'])->whereNumber('id');#->middleware('throttle:30,1');
        Route::put('/conversations/{id}/read', [ConversationController::class, 'markRead'])->whereNumber('id');#->middleware('throttle:30,1');
        Route::put('/conversations/{id}/favorite', [ConversationController::class, 'favorite'])->whereNumber('id');#->middleware('throttle:30,1');
        Route::delete('/conversations/{id}', [ConversationController::class, 'archive'])->whereNumber('id');#->middleware('throttle:20,1');

        // Bookmarked campaigns.
        Route::get('/bookmarks', [BookmarkController::class, 'index']);#->middleware('throttle:60,1');
        Route::post('/bookmarks', [BookmarkController::class, 'store']);#->middleware('throttle:30,1');
        Route::delete('/bookmarks/{campaignId}', [BookmarkController::class, 'destroy'])->whereNumber('campaignId');#->middleware('throttle:30,1');

        // Item donations.
        Route::post('/item-donations', [ItemDonationController::class, 'store']);#->middleware('throttle:30,1');
        Route::get('/item-donations/history', [ItemDonationController::class, 'history']);#->middleware('throttle:60,1');
        Route::get('/item-donations/{id}', [ItemDonationController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
        Route::patch('/item-donations/{id}/cancel', [ItemDonationController::class, 'cancel'])->whereNumber('id');#->middleware('throttle:20,1');

        // Combined donation history.
        Route::get('/donations/history', [DonationHistoryController::class, 'index']);#->middleware('throttle:60,1');

        // Money donations.
        Route::post('/money-donations', [MoneyDonationController::class, 'store']);#->middleware('throttle:30,1');
        Route::get('/money-donations/history', [MoneyDonationController::class, 'history']);#->middleware('throttle:60,1');
        Route::get('/money-donations/{id}', [MoneyDonationController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');

        // User notifications.
        Route::get('/notifications', [NotificationController::class, 'index']);#->middleware('throttle:60,1');
        Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');#->middleware('throttle:30,1');
    });

    // Fundraiser donation monitoring, withdrawals, and transparency reports.
    Route::prefix('fundraiser')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::get('/campaigns/{id}/donations', [FundraiserDonationController::class, 'index'])->whereNumber('id');#->middleware('throttle:60,1');
        Route::put('/item-allocations/{id}/receive', [FundraiserDonationController::class, 'receive'])->whereNumber('id');#->middleware('throttle:30,1');
        Route::put('/item-allocations/{id}/status', [FundraiserDonationController::class, 'updateStatus'])->whereNumber('id');#->middleware('throttle:30,1');

        Route::get('/withdrawals', [WithdrawalController::class, 'index']);#->middleware('throttle:60,1');
        Route::post('/withdrawals', [WithdrawalController::class, 'store']);#->middleware('throttle:20,1');
        Route::get('/campaigns/{id}/usage-reports', [UsageReportController::class, 'index'])->whereNumber('id');#->middleware('throttle:60,1');
        Route::post('/campaigns/{id}/usage-reports', [UsageReportController::class, 'store'])->whereNumber('id');#->middleware('throttle:20,1');
    });

    // Fundraiser verification application.
    Route::prefix('fundraiser-verification')->middleware('account.active')->group(function () {
        Route::get('/status', [FundraiserVerificationController::class, 'status']);
        Route::post('/send-otp', [FundraiserVerificationOtpController::class, 'send']);#->middleware('throttle:3,1');
        Route::post('/resend-otp', [FundraiserVerificationOtpController::class, 'send']);#->middleware('throttle:3,1');
        Route::post('/verify-otp', [FundraiserVerificationOtpController::class, 'verify']);#->middleware('throttle:10,1');
        Route::post('/', [FundraiserVerificationController::class, 'store']);
    });

    Route::prefix('fundraiser-verifications')->middleware('account.active')->group(function () {
        Route::post('/', [FundraiserVerificationController::class, 'storeAutomated']);
        Route::get('/me', [FundraiserVerificationController::class, 'me']);
    });

    // Campaign management for approved fundraisers.
    Route::prefix('my-campaigns')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::get('/', [CampaignController::class, 'index']);#->middleware('throttle:60,1');
        Route::post('/', [CampaignController::class, 'store']);#->middleware('throttle:10,1');
        Route::get('/{id}', [CampaignController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
        Route::get('/{id}/preview', [CampaignController::class, 'preview'])->whereNumber('id');#->middleware('throttle:60,1');
        Route::put('/{id}', [CampaignController::class, 'update'])->whereNumber('id');#->middleware('throttle:10,1');
        Route::post('/{id}/submit', [CampaignController::class, 'submit'])->whereNumber('id');#->middleware('throttle:10,1');
        Route::delete('/{id}', [CampaignController::class, 'destroy'])->whereNumber('id');#->middleware('throttle:10,1');

        Route::scopeBindings()->group(function () {
            Route::get('/{campaign}/item-requirements', [CampaignItemRequirementController::class, 'index'])->whereNumber('campaign');#->middleware('throttle:60,1');
            Route::post('/{campaign}/item-requirements', [CampaignItemRequirementController::class, 'store'])->whereNumber('campaign');#->middleware('throttle:20,1');
            Route::get('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'show'])->whereNumber(['campaign', 'requirement']);#->middleware('throttle:60,1');
            Route::put('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'update'])->whereNumber(['campaign', 'requirement']);#->middleware('throttle:20,1');
            Route::delete('/{campaign}/item-requirements/{requirement}', [CampaignItemRequirementController::class, 'destroy'])->whereNumber(['campaign', 'requirement']);#->middleware('throttle:20,1');

            Route::get('/{campaign}/locations', [CampaignLocationController::class, 'index'])->whereNumber('campaign');#->middleware('throttle:60,1');
            Route::post('/{campaign}/locations', [CampaignLocationController::class, 'store'])->whereNumber('campaign');#->middleware('throttle:20,1');
            Route::get('/{campaign}/locations/{location}', [CampaignLocationController::class, 'show'])->whereNumber(['campaign', 'location']);#->middleware('throttle:60,1');
            Route::put('/{campaign}/locations/{location}', [CampaignLocationController::class, 'update'])->whereNumber(['campaign', 'location']);#->middleware('throttle:20,1');
            Route::delete('/{campaign}/locations/{location}', [CampaignLocationController::class, 'destroy'])->whereNumber(['campaign', 'location']);#->middleware('throttle:20,1');
        });
    });

    // Authenticated user profile.
    Route::get('/profile', [ProfileController::class, 'show']);#->middleware(['throttle:60,1', 'account.active']);
    Route::put('/profile', [ProfileController::class, 'update']);#->middleware(['throttle:10,1', 'account.active']);
    Route::get('/profile/notification-preferences', [ProfileController::class, 'showNotificationPreferences']);#->middleware(['throttle:60,1', 'account.active']);
    Route::put('/profile/notification-preferences', [ProfileController::class, 'updateNotificationPreferences']);#->middleware(['throttle:30,1', 'account.active']);
});

/*
|--------------------------------------------------------------------------
| Admin APIs
|--------------------------------------------------------------------------
| All routes in this group require an authenticated, active administrator.
*/
Route::prefix('admin')->middleware(['auth:sanctum', 'account.active', 'admin'])->group(function () {
    // Dashboard metrics.
    Route::get('/dashboard', AdminDashboardController::class);#->middleware('throttle:60,1');

    // User management.
    Route::get('/users', [UserManagementController::class, 'index']);#->middleware('throttle:60,1');
    Route::get('/users/{id}', [UserManagementController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
    Route::put('/users/{id}/status', [UserManagementController::class, 'updateStatus'])->whereNumber('id');#->middleware('throttle:30,1');

    // Campaign category master data.
    Route::get('/campaign-categories', [MasterDataManagementController::class, 'indexCampaignCategories']);#->middleware('throttle:60,1');
    Route::post('/campaign-categories', [MasterDataManagementController::class, 'storeCampaignCategory']);#->middleware('throttle:30,1');
    Route::put('/campaign-categories/{id}', [MasterDataManagementController::class, 'updateCampaignCategory'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::delete('/campaign-categories/{id}', [MasterDataManagementController::class, 'destroyCampaignCategory'])->whereNumber('id');#->middleware('throttle:30,1');

    // Item category master data.
    Route::get('/item-categories', [MasterDataManagementController::class, 'indexItemCategories']);#->middleware('throttle:60,1');
    Route::post('/item-categories', [MasterDataManagementController::class, 'storeItemCategory']);#->middleware('throttle:30,1');
    Route::put('/item-categories/{id}', [MasterDataManagementController::class, 'updateItemCategory'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::delete('/item-categories/{id}', [MasterDataManagementController::class, 'destroyItemCategory'])->whereNumber('id');#->middleware('throttle:30,1');

    // Location master data.
    Route::get('/locations', [MasterDataManagementController::class, 'indexLocations']);#->middleware('throttle:60,1');
    Route::post('/locations', [MasterDataManagementController::class, 'storeLocation']);#->middleware('throttle:30,1');
    Route::put('/locations/{id}', [MasterDataManagementController::class, 'updateLocation'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::delete('/locations/{id}', [MasterDataManagementController::class, 'destroyLocation'])->whereNumber('id');#->middleware('throttle:30,1');

    // Donation and payment monitoring.
    Route::get('/item-donations', [MonitoringController::class, 'itemDonations']);#->middleware('throttle:60,1');
    Route::get('/money-donations', [MonitoringController::class, 'moneyDonations']);#->middleware('throttle:60,1');
    Route::get('/monitoring', [MonitoringController::class, 'monitoring']);#->middleware('throttle:60,1');
    Route::get('/payment-logs', [MonitoringController::class, 'paymentLogs']);#->middleware('throttle:60,1');

    // Platform notifications.
    Route::get('/notifications', [AdminNotificationController::class, 'index']);#->middleware('throttle:60,1');
    Route::post('/notifications', [AdminNotificationController::class, 'store']);#->middleware('throttle:30,1');

    // Platform settings.
    Route::get('/settings', [SettingController::class, 'index']);#->middleware('throttle:60,1');
    Route::put('/settings', [SettingController::class, 'update']);#->middleware('throttle:30,1');

    // FAQ management.
    Route::get('/faqs', [AdminFaqController::class, 'index']);#->middleware('throttle:60,1');
    Route::post('/faqs', [AdminFaqController::class, 'store']);#->middleware('throttle:30,1');
    Route::get('/faqs/{id}', [AdminFaqController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
    Route::put('/faqs/{id}', [AdminFaqController::class, 'update'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::delete('/faqs/{id}', [AdminFaqController::class, 'destroy'])->whereNumber('id');#->middleware('throttle:30,1');

    // Fundraiser verification queue.
    Route::get('/fundraiser-verifications', [AdminFundraiserVerificationController::class, 'index']);#->middleware('throttle:60,1');
    Route::get('/fundraiser-verifications/{id}', [AdminFundraiserVerificationController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
    Route::get('/fundraiser-verifications/{id}/ktp', [AdminFundraiserVerificationController::class, 'ktp'])->whereNumber('id');#->middleware('throttle:60,1');
    Route::post('/fundraiser-verifications/{id}/approve', [AdminFundraiserVerificationController::class, 'approve'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::post('/fundraiser-verifications/{id}/reject', [AdminFundraiserVerificationController::class, 'rejectAutomated'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::post('/fundraiser-verifications/{id}/reject-automated', [AdminFundraiserVerificationController::class, 'rejectAutomated'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::post('/fundraiser-verifications/{id}/revision', [AdminFundraiserVerificationController::class, 'revision'])->whereNumber('id');#->middleware('throttle:30,1');

    // Campaign verification queue.
    Route::get('/campaigns', [CampaignReviewController::class, 'index']);#->middleware('throttle:60,1');
    Route::get('/campaigns/{id}', [CampaignReviewController::class, 'show'])->whereNumber('id');#->middleware('throttle:60,1');
    Route::post('/campaigns/{id}/approve', [CampaignReviewController::class, 'approve'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::post('/campaigns/{id}/reject', [CampaignReviewController::class, 'reject'])->whereNumber('id');#->middleware('throttle:30,1');
    Route::post('/campaigns/{id}/revision', [CampaignReviewController::class, 'revision'])->whereNumber('id');#->middleware('throttle:30,1');

    // Withdrawal verification queue.
    Route::get('/withdrawals', [WithdrawalReviewController::class, 'index']);#->middleware('throttle:60,1');
    Route::put('/withdrawals/{id}/verify', [WithdrawalReviewController::class, 'verify'])->whereNumber('id');#->middleware('throttle:30,1');
});
