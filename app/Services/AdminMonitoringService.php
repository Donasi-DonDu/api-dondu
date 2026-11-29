<?php

namespace App\Services;

use App\Repositories\Contracts\AdminMonitoringInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminMonitoringService
{
    public function __construct(private readonly AdminMonitoringInterface $monitoringRepo) {}

    /** @param array<string, mixed> $filters */
    public function getItemDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->monitoringRepo->getItemDonations($filters, $perPage);
    }

    /** @param array<string, mixed> $filters */
    public function getMoneyDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->monitoringRepo->getMoneyDonations($filters, $perPage);
    }

    /**
     * @return array{summary: array<string, mixed>, campaigns: LengthAwarePaginator}
     */
    public function getMonitoring(int $perPage = 15): array
    {
        return [
            'summary' => $this->monitoringRepo->getPlatformTransparencySummary(),
            'campaigns' => $this->monitoringRepo->getCampaignTransparencyPaginated($perPage),
        ];
    }

    /** @param array<string, mixed> $filters */
    public function getPaymentLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->monitoringRepo->getPaymentLogs($filters, $perPage);
    }
}
