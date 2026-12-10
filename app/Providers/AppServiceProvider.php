<?php

namespace App\Providers;

use App\Contracts\CacheManagerInterface;
use App\Contracts\FileStorageInterface;
use App\Contracts\FundraiserVerificationServiceInterface;
use App\Contracts\KycVerificationServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\TransactionManagerInterface;
use App\Repositories\Contracts\AdminDashboardInterface;
use App\Repositories\Contracts\AdminMasterDataInterface;
use App\Repositories\Contracts\AdminMonitoringInterface;
use App\Repositories\Contracts\AdminUserInterface;
use App\Repositories\Contracts\AuditLogInterface;
use App\Repositories\Contracts\BookmarkInterface;
use App\Repositories\Contracts\CampaignCommentInterface;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\CampaignItemRequirementInterface;
use App\Repositories\Contracts\ConversationInterface;
use App\Repositories\Contracts\DonationHistoryInterface;
use App\Repositories\Contracts\FaqInterface;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use App\Repositories\Contracts\FundraiserVerificationOtpInterface;
use App\Repositories\Contracts\FundraiserVerificationRepositoryInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\ItemDonationLocationInterface;
use App\Repositories\Contracts\LocationInterface;
use App\Repositories\Contracts\MasterDataInterface;
use App\Repositories\Contracts\MoneyDonationInterface;
use App\Repositories\Contracts\NotificationInterface;
use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\PaymentLogInterface;
use App\Repositories\Contracts\RegistrationTokenInterface;
use App\Repositories\Contracts\ResetTokenInterface;
use App\Repositories\Contracts\SettingInterface;
use App\Repositories\Contracts\UsageReportInterface;
use App\Repositories\Contracts\UserInterface;
use App\Repositories\Contracts\WithdrawalInterface;
use App\Repositories\Eloquents\AdminDashboardEloquent;
use App\Repositories\Eloquents\AdminMasterDataEloquent;
use App\Repositories\Eloquents\AdminMonitoringEloquent;
use App\Repositories\Eloquents\AdminUserEloquent;
use App\Repositories\Eloquents\AuditLogEloquent;
use App\Repositories\Eloquents\BookmarkEloquent;
use App\Repositories\Eloquents\CampaignCommentEloquent;
use App\Repositories\Eloquents\CampaignEloquent;
use App\Repositories\Eloquents\CampaignItemRequirementEloquent;
use App\Repositories\Eloquents\ConversationEloquent;
use App\Repositories\Eloquents\DonationHistoryEloquent;
use App\Repositories\Eloquents\FaqEloquent;
use App\Repositories\Eloquents\FundraiserApplicationEloquent;
use App\Repositories\Eloquents\FundraiserVerificationOtpEloquent;
use App\Repositories\Eloquents\ItemDonationEloquent;
use App\Repositories\Eloquents\ItemDonationLocationEloquent;
use App\Repositories\Eloquents\LocationEloquent;
use App\Repositories\Eloquents\MasterDataEloquent;
use App\Repositories\Eloquents\MoneyDonationEloquent;
use App\Repositories\Eloquents\NotificationEloquent;
use App\Repositories\Eloquents\OtpEloquent;
use App\Repositories\Eloquents\PaymentLogEloquent;
use App\Repositories\Eloquents\RegistrationTokenEloquent;
use App\Repositories\Eloquents\ResetTokenEloquent;
use App\Repositories\Eloquents\SettingEloquent;
use App\Repositories\Eloquents\UsageReportEloquent;
use App\Repositories\Eloquents\UserEloquent;
use App\Repositories\Eloquents\WithdrawalEloquent;
use App\Services\FundraiserVerificationService;
use App\Services\KycVerificationService;
use App\Support\LaravelCacheManager;
use App\Support\LaravelFileStorage;
use App\Support\LaravelTransactionManager;
use App\Support\MidtransPaymentGateway;
use App\Support\SimulatedPaymentGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserInterface::class, UserEloquent::class);
        $this->app->bind(OtpInterface::class, OtpEloquent::class);
        $this->app->bind(ResetTokenInterface::class, ResetTokenEloquent::class);
        $this->app->bind(RegistrationTokenInterface::class, RegistrationTokenEloquent::class);
        $this->app->bind(CampaignInterface::class, CampaignEloquent::class);
        $this->app->bind(CampaignCommentInterface::class, CampaignCommentEloquent::class);
        $this->app->bind(ConversationInterface::class, ConversationEloquent::class);
        $this->app->bind(BookmarkInterface::class, BookmarkEloquent::class);
        $this->app->bind(CampaignItemRequirementInterface::class, CampaignItemRequirementEloquent::class);
        $this->app->bind(MasterDataInterface::class, MasterDataEloquent::class);
        $this->app->bind(FaqInterface::class, FaqEloquent::class);
        $this->app->bind(FundraiserApplicationInterface::class, FundraiserApplicationEloquent::class);
        $this->app->bind(FundraiserVerificationRepositoryInterface::class, FundraiserApplicationEloquent::class);
        $this->app->bind(FundraiserVerificationOtpInterface::class, FundraiserVerificationOtpEloquent::class);
        $this->app->bind(ItemDonationInterface::class, ItemDonationEloquent::class);
        $this->app->bind(LocationInterface::class, LocationEloquent::class);
        $this->app->bind(ItemDonationLocationInterface::class, ItemDonationLocationEloquent::class);
        $this->app->bind(MoneyDonationInterface::class, MoneyDonationEloquent::class);
        $this->app->bind(PaymentLogInterface::class, PaymentLogEloquent::class);
        $this->app->bind(WithdrawalInterface::class, WithdrawalEloquent::class);
        $this->app->bind(UsageReportInterface::class, UsageReportEloquent::class);
        $this->app->bind(DonationHistoryInterface::class, DonationHistoryEloquent::class);
        $this->app->bind(AuditLogInterface::class, AuditLogEloquent::class);
        $this->app->bind(AdminDashboardInterface::class, AdminDashboardEloquent::class);
        $this->app->bind(AdminUserInterface::class, AdminUserEloquent::class);
        $this->app->bind(AdminMasterDataInterface::class, AdminMasterDataEloquent::class);
        $this->app->bind(AdminMonitoringInterface::class, AdminMonitoringEloquent::class);
        $this->app->bind(NotificationInterface::class, NotificationEloquent::class);
        $this->app->bind(SettingInterface::class, SettingEloquent::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
        $this->app->bind(CacheManagerInterface::class, LaravelCacheManager::class);
        $this->app->bind(FileStorageInterface::class, LaravelFileStorage::class);
        $this->app->bind(KycVerificationServiceInterface::class, KycVerificationService::class);
        $this->app->bind(FundraiserVerificationServiceInterface::class, FundraiserVerificationService::class);
        $this->app->bind(PaymentGatewayInterface::class, function ($app): PaymentGatewayInterface {
            $driver = $app['config']->get('services.payment_gateway.driver');

            return $driver === 'midtrans'
                ? new MidtransPaymentGateway
                : new SimulatedPaymentGateway;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
