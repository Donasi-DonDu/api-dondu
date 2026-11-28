<?php

namespace App\Repositories\Contracts;

use App\Models\UsageReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UsageReportInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): UsageReport;

    public function getByCampaignId(int $campaignId, int $perPage = 15): LengthAwarePaginator;

    public function getPublicDisbursements(int $perPage = 15): LengthAwarePaginator;
}
