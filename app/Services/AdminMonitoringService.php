<?php

namespace App\Services;

use App\Repositories\Contracts\AdminMonitoringInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminMonitoringService
{
    public function __construct(private readonly AdminMonitoringInterface $monitoringRepo) {}

    public function getItemDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->monitoringRepo->getItemDonations($filters, $perPage);
    }

    public function getMoneyDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->monitoringRepo->getMoneyDonations($filters, $perPage);
    }

    public function getMonitoring(int $perPage = 15): array
    {
        return [
            'summary' => $this->monitoringRepo->getPlatformTransparencySummary(),
            'campaigns' => $this->monitoringRepo->getCampaignTransparencyPaginated($perPage),
        ];
    }

    public function getPaymentLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->monitoringRepo->getPaymentLogs($filters, $perPage);
    }
}
