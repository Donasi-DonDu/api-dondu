<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CampaignReviewController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\FundraiserVerificationController as AdminFundraiserVerificationController;
use App\Http\Controllers\Admin\ItemDonationReviewController;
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
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DonationHistoryController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\FundraiserDonationController;
use App\Http\Controllers\FundraiserVerificationController;
use App\Http\Controllers\FundraiserVerificationOtpController;
use App\Http\Controllers\ItemCategoryController;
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
| Public Authentication Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::prefix('register')->group(function () {
        Route::post('/send-otp', RegisterSendOtpController::class);
        Route::post('/resend-otp', RegisterSendOtpController::class);
        Route::post('/verify-otp', RegisterVerifyOtpController::class);
        Route::post('/', RegisterController::class);
    });

    Route::post('/login', LoginController::class);
    Route::post('/refresh', RefreshTokenController::class);

    Route::prefix('google')->controller(GoogleAuthController::class)->group(function () {
        Route::get('/redirect', 'redirect');
        Route::get('/callback', 'callback');
        Route::post('/exchange', 'exchange');
        Route::post('/complete-registration', 'completeRegistration');
    });

    Route::prefix('forgot-password')->group(function () {
        Route::post('/', ForgotPasswordController::class);
        Route::post('/resend-otp', ForgotPasswordController::class);
        Route::post('/verify-otp', ForgotPasswordVerifyOtpController::class);
    });

    Route::post('/reset-password', ResetPasswordController::class);
});

/*
|--------------------------------------------------------------------------
| Public Catalog, Master Data & Webhook Routes
|--------------------------------------------------------------------------
*/
Route::get('/master-data', MasterDataController::class);
Route::get('/item-categories', [ItemCategoryController::class, 'index']);
Route::get('/faqs', [FaqController::class, 'index']);
Route::get('/disbursements', [UsageReportController::class, 'publicDisbursements']);
Route::post('/webhooks/payment-gateway', PaymentWebhookController::class)->middleware('callback.token');

Route::prefix('campaigns')->group(function () {
    Route::controller(PublicCampaignController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show')->whereNumber('id');
    });
    Route::get('/{id}/comments', [CampaignCommentController::class, 'index'])->whereNumber('id');
});
Route::get('/comments/{id}/replies', [CampaignCommentController::class, 'replies'])->whereNumber('id');

Route::prefix('item-donations')->controller(ItemDonationController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/filters', 'filters');
    Route::get('/{id}', 'show')->whereNumber('id');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes (Sanctum + Access Token)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'access.token'])->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('/logout', LogoutController::class);
    });

    Route::post('/uploads', UploadController::class);

    Route::middleware('account.active')->group(function () {

        Route::prefix('profile')->controller(ProfileController::class)->group(function () {
            Route::get('/', 'show');
            Route::put('/', 'update');
            Route::delete('/', 'destroy');
            Route::put('/bank-account', 'updateBankAccount');
            Route::get('/notification-preferences', 'showNotificationPreferences');
            Route::put('/notification-preferences', 'updateNotificationPreferences');
            Route::put('/password', 'updatePassword');
            Route::get('/sessions', 'sessions');
            Route::delete('/sessions/{id}', 'deleteSession')->whereNumber('id');
        });

        Route::post('/campaigns/{id}/comments', [CampaignCommentController::class, 'store'])->whereNumber('id');
        Route::delete('/comments/{id}', [CampaignCommentController::class, 'destroy'])->whereNumber('id');

        Route::post('/campaigns/{campaignId}/conversations', [ConversationController::class, 'start'])->whereNumber('campaignId');
        Route::post('/item-donations/{itemDonationId}/conversations', [ConversationController::class, 'startFromItemDonation'])->whereNumber('itemDonationId');
        Route::prefix('conversations')->controller(ConversationController::class)->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}/messages', 'messages')->whereNumber('id');
            Route::post('/{id}/messages', 'storeMessage')->whereNumber('id');
            Route::put('/{id}/read', 'markRead')->whereNumber('id');
            Route::put('/{id}/favorite', 'favorite')->whereNumber('id');
            Route::delete('/{id}', 'archive')->whereNumber('id');
        });

        Route::prefix('bookmarks')->controller(BookmarkController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::delete('/{campaignId}', 'destroy')->whereNumber('campaignId');
        });

        Route::prefix('item-donations')->controller(BookmarkController::class)->group(function () {
            Route::get('/bookmarks', 'itemDonationsIndex');
            Route::post('/bookmarks', 'storeItemDonation');
            Route::delete('/bookmarks/{itemDonationId}', 'destroyItemDonation')->whereNumber('itemDonationId');
        });

        Route::prefix('item-donations')->controller(ItemDonationController::class)->group(function () {
            Route::post('/', 'store');
            Route::put('/{id}', 'update')->whereNumber('id');
            Route::post('/{id}/submit', 'submit')->whereNumber('id');
            Route::patch('/{id}/status', 'updateStatus')->whereNumber('id');
            Route::delete('/{id}', 'destroy')->whereNumber('id');
        });

        Route::get('/donations/history', [DonationHistoryController::class, 'index']);

        Route::prefix('money-donations')->controller(MoneyDonationController::class)->group(function () {
            Route::post('/', 'store');
            Route::get('/history', 'history');
            Route::get('/{id}', 'show')->whereNumber('id');
        });

        Route::prefix('notifications')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index');
            Route::put('/read-all', 'markAllAsRead');
            Route::put('/{id}/read', 'markAsRead')->whereNumber('id');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | User Ownership Routes (/my/*)
    |--------------------------------------------------------------------------
    */
    Route::prefix('my')->group(function () {
        Route::get('/item-donations', [ItemDonationController::class, 'myIndex'])
            ->middleware('account.active');

        Route::prefix('campaigns')
            ->controller(CampaignController::class)
            ->middleware(['fundraiser', 'account.active'])
            ->group(function () {
                Route::get('/', 'index');
                Route::post('/', 'store');
                Route::get('/{id}', 'show')->whereNumber('id');
                Route::get('/{id}/preview', 'preview')->whereNumber('id');
                Route::put('/{id}', 'update')->whereNumber('id');
                Route::post('/{id}/submit', 'submit')->whereNumber('id');
                Route::delete('/{id}', 'destroy')->whereNumber('id');
            });
    });

    /*
    |--------------------------------------------------------------------------
    | Fundraiser Verification (7-Step KYC)
    |--------------------------------------------------------------------------
    */
    Route::prefix('fundraiser-verification')->middleware('account.active')->group(function () {
        Route::controller(FundraiserVerificationOtpController::class)->group(function () {
            Route::post('/send-otp', 'send');
            Route::post('/resend-otp', 'send');
            Route::post('/verify-otp', 'verify');
        });

        Route::controller(FundraiserVerificationController::class)->group(function () {
            Route::get('/status', 'status');
            Route::post('/kyc', 'verifyKyc');
            Route::post('/submit', 'submit');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Fundraiser Management Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('fundraiser')->middleware(['fundraiser', 'account.active'])->group(function () {
        Route::prefix('withdrawals')->controller(WithdrawalController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
        });

        Route::prefix('campaigns/{id}')->group(function () {
            Route::get('/donations', [FundraiserDonationController::class, 'index'])->whereNumber('id');

            Route::controller(UsageReportController::class)->group(function () {
                Route::get('/usage-reports', 'index')->whereNumber('id');
                Route::post('/usage-reports', 'store')->whereNumber('id');
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth:sanctum', 'access.token', 'account.active', 'admin'])->group(function () {

    Route::get('/dashboard', AdminDashboardController::class);
    Route::get('/dashboard/chart', [AdminDashboardController::class, 'chart']);

    Route::prefix('users')->controller(UserManagementController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::put('/{id}/status', 'updateStatus')->whereNumber('id');
    });

    Route::prefix('campaign-categories')->controller(MasterDataManagementController::class)->group(function () {
        Route::get('/', 'indexCampaignCategories');
        Route::post('/', 'storeCampaignCategory');
        Route::put('/{id}', 'updateCampaignCategory')->whereNumber('id');
        Route::delete('/{id}', 'destroyCampaignCategory')->whereNumber('id');
    });

    Route::prefix('item-categories')->controller(MasterDataManagementController::class)->group(function () {
        Route::get('/', 'indexItemCategories');
        Route::get('/{id}', 'showItemCategory')->whereNumber('id');
        Route::post('/', 'storeItemCategory');
        Route::put('/{id}', 'updateItemCategory')->whereNumber('id');
        Route::delete('/{id}', 'destroyItemCategory')->whereNumber('id');
    });

    Route::prefix('item-donations')->group(function () {
        Route::get('/', [MonitoringController::class, 'itemDonations']);
        Route::controller(ItemDonationReviewController::class)->group(function () {
            Route::get('/{id}', 'show')->whereNumber('id');
            Route::post('/{id}/approve', 'approve')->whereNumber('id');
            Route::post('/{id}/reject', 'reject')->whereNumber('id');
        });
    });

    Route::get('/money-donations', [MonitoringController::class, 'moneyDonations']);
    Route::get('/monitoring', [MonitoringController::class, 'monitoring']);
    Route::get('/payment-logs', [MonitoringController::class, 'paymentLogs']);

    Route::prefix('notifications')->controller(AdminNotificationController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
    });

    Route::prefix('settings')->controller(SettingController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('/', 'update');
    });

    Route::prefix('faqs')->controller(AdminFaqController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::put('/{id}', 'update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->whereNumber('id');
    });

    Route::prefix('fundraiser-verifications')->controller(AdminFundraiserVerificationController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::get('/{id}/ktp', 'ktp')->whereNumber('id');
        Route::post('/{id}/approve', 'approve')->whereNumber('id');
        Route::post('/{id}/reject', 'rejectAutomated')->whereNumber('id');
        Route::post('/{id}/revision', 'revision')->whereNumber('id');
    });

    Route::prefix('campaigns')->controller(CampaignReviewController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/{id}/approve', 'approve')->whereNumber('id');
        Route::post('/{id}/reject', 'reject')->whereNumber('id');
        Route::post('/{id}/revision', 'revision')->whereNumber('id');
        Route::post('/{id}/deactivate', 'deactivate')->whereNumber('id');
    });

    Route::prefix('withdrawals')->controller(WithdrawalReviewController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('/{id}/verify', 'verify')->whereNumber('id');
    });
});
