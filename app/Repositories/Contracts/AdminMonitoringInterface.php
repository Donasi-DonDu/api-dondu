<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdminMonitoringInterface
{
    /** @param array<string, mixed> $filters */
    public function getItemDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /** @param array<string, mixed> $filters */
    public function getMoneyDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /** @return array<string, mixed> */
    public function getPlatformTransparencySummary(): array;

    public function getCampaignTransparencyPaginated(int $perPage = 15): LengthAwarePaginator;

    /** @param array<string, mixed> $filters */
    public function getPaymentLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
