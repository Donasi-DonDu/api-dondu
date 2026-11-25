<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminDashboardResource;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function __invoke()
    {
        $totalUsers = User::count();

        $verifiedFundraisers = FundraiserApplication::where('status', 'approved')->count() + User::where('fundraiser_status', 'approved')->count();

        $activeCampaigns = Campaign::where('status', 'aktif')->count();

        $totalMoneyCollected = MoneyDonation::where('payment_status', 'paid')
            ->sum('amount');

        $totalItemsDonated = ItemDonation::sum('total_quantity');

        $pendingCampaignVerifications = Campaign::where('status', 'menunggu_verifikasi')->count();

        $pendingFundraiserApplications = FundraiserApplication::where('status', 'menunggu_verifikasi')->count();

        return ResponseHelper::success(new AdminDashboardResource([
            'total_users' => $totalUsers,
            'verified_fundraisers' => $verifiedFundraisers,
            'active_campaigns' => $activeCampaigns,
            'total_money_collected' => $totalMoneyCollected,
            'total_items_donated' => $totalItemsDonated,
            'verification_queue' => [
                'pending_campaigns' => $pendingCampaignVerifications,
                'pending_fundraiser_applications' => $pendingFundraiserApplications,
            ],
        ]), trans('admin.dashboard_retrieved'));
    }
}