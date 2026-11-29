<?php

namespace App\Services;

use App\Repositories\Contracts\AdminDashboardInterface;

class AdminDashboardService
{
    public function __construct(private readonly AdminDashboardInterface $dashboardRepo) {}

    public function getDashboardData(): array
    {
        return [
            'total_users' => $this->dashboardRepo->getTotalUsers(),
            'verified_fundraisers' => $this->dashboardRepo->getVerifiedFundraisers(),
            'active_campaigns' => $this->dashboardRepo->getActiveCampaigns(),
            'total_money_collected' => $this->dashboardRepo->getTotalMoneyCollected(),
            'total_items_donated' => $this->dashboardRepo->getTotalItemsDonated(),
            'verification_queue' => [
                'pending_campaigns' => $this->dashboardRepo->getPendingCampaignVerifications(),
                'pending_fundraiser_applications' => $this->dashboardRepo->getPendingFundraiserApplications(),
            ],
        ];
    }
}
