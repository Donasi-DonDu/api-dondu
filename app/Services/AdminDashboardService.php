<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Repositories\Contracts\AdminDashboardInterface;

class AdminDashboardService
{
    public const CACHE_KEY = 'admin_dashboard:summary';

    private const CACHE_TTL_SECONDS = 120;

    public function __construct(
        private readonly AdminDashboardInterface $dashboardRepo,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function getDashboardData(): array
    {
        return $this->cacheManager->remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, fn (): array => [
            'total_users' => $this->dashboardRepo->getTotalUsers(),
            'verified_fundraisers' => $this->dashboardRepo->getVerifiedFundraisers(),
            'active_campaigns' => $this->dashboardRepo->getActiveCampaigns(),
            'total_money_collected' => $this->dashboardRepo->getTotalMoneyCollected(),
            'total_items_donated' => $this->dashboardRepo->getTotalItemsDonated(),
            'verification_queue' => [
                'pending_campaigns' => $this->dashboardRepo->getPendingCampaignVerifications(),
                'pending_fundraiser_applications' => $this->dashboardRepo->getPendingFundraiserApplications(),
            ],
        ]);
    }

    public function getChartData(string $period, string $donationType): array
    {
        [$from, $to, $bucket] = match ($period) {
            'day' => [now()->subHours(23)->startOfHour(), now()->endOfHour(), 'hour'],
            'year' => [now()->subMonthsNoOverflow(11)->startOfMonth(), now()->endOfMonth(), 'month'],
            default => [now()->subDays(29)->startOfDay(), now()->endOfDay(), 'day'],
        };

        $data = $this->cacheManager->remember(
            self::CACHE_KEY.':chart:'.$period.':'.$donationType,
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->dashboardRepo->getChartData($from, $to, $bucket, $donationType),
        );

        return [
            'period' => $period,
            'donation_type' => $donationType,
            'from' => $from->toISOString(),
            'to' => $to->toISOString(),
            ...$data,
        ];
    }
}
