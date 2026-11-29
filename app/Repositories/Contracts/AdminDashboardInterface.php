<?php

namespace App\Repositories\Contracts;

interface AdminDashboardInterface
{
    public function getTotalUsers(): int;

    public function getVerifiedFundraisers(): int;

    public function getActiveCampaigns(): int;

    public function getTotalMoneyCollected(): int;

    public function getTotalItemsDonated(): int;

    public function getPendingCampaignVerifications(): int;

    public function getPendingFundraiserApplications(): int;
}
