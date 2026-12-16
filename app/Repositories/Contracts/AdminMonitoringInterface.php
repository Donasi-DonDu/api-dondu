<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdminMonitoringInterface
{
    public function getItemDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getMoneyDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getPlatformTransparencySummary(): array;

    public function getCampaignTransparencyPaginated(int $perPage = 15): LengthAwarePaginator;

    public function getPaymentLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
