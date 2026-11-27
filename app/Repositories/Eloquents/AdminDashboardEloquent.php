<?php

namespace App\Repositories\Eloquents;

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
        return FundraiserApplication::where('status', 'approved')->count();
    }

    public function getActiveCampaigns(): int
    {
        return Campaign::where('status', 'aktif')->count();
    }

    public function getTotalMoneyCollected(): int
    {
        return (int) MoneyDonation::where('payment_status', 'paid')
            ->sum('amount');
    }

    public function getTotalItemsDonated(): int
    {
        return ItemDonation::sum('total_quantity');
    }

    public function getPendingCampaignVerifications(): int
    {
        return Campaign::where('status', 'menunggu_verifikasi')->count();
    }

    public function getPendingFundraiserApplications(): int
    {
        return FundraiserApplication::where('status', 'menunggu_verifikasi')->count();
    }
}
