<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Enums\FundraiserStatus;
use App\Enums\ItemDonationStatus;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\User;
use App\Repositories\Contracts\AdminDashboardInterface;

class AdminDashboardEloquent implements AdminDashboardInterface
{
    public function getTotalUsers(): int
    {
        return User::count();
    }

    public function getVerifiedFundraisers(): int
    {
        return FundraiserApplication::where('status', FundraiserStatus::APPROVED->value)->count();
    }

    public function getActiveCampaigns(): int
    {
        return Campaign::where('status', CampaignStatus::ACTIVE->value)->count();
    }

    public function getTotalMoneyCollected(): int
    {
        return (int) MoneyDonation::where('payment_status', 'paid')
            ->sum('amount');
    }

    public function getTotalItemsDonated(): int
    {
        return (int) ItemDonation::whereIn('status', [
            ItemDonationStatus::RECEIVED->value,
            ItemDonationStatus::InDistribution->value,
            ItemDonationStatus::Distributed->value,
        ])->sum('total_quantity');
    }

    public function getPendingCampaignVerifications(): int
    {
        return Campaign::where('status', CampaignStatus::PENDING_VERIFICATION->value)->count();
    }

    public function getPendingFundraiserApplications(): int
    {
        return FundraiserApplication::whereIn('status', [
            FundraiserStatus::PENDING_VERIFICATION->value,
            FundraiserStatus::Pending->value,
        ])->count();
    }
}
