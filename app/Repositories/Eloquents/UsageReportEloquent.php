<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Models\UsageReport;
use App\Repositories\Contracts\UsageReportInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UsageReportEloquent implements UsageReportInterface
{
    private const MAX_PER_PAGE = 50;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): UsageReport
    {
        $report = UsageReport::create($data);

        return $report->load(['campaign.user:id,name', 'withdrawal:id,amount,status,processed_at']);
    }

    public function getByCampaignId(int $campaignId, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return UsageReport::query()
            ->with(['campaign.user:id,name', 'withdrawal:id,amount,status,processed_at'])
            ->where('campaign_id', $campaignId)
            ->orderByDesc('reported_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getPublicDisbursements(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return UsageReport::query()
            ->with(['campaign.user:id,name', 'withdrawal:id,amount,status,processed_at'])
            ->whereHas('campaign', fn ($q) => $q->whereIn('status', [
                CampaignStatus::ACTIVE->value,
                CampaignStatus::COMPLETED->value,
            ]))
            ->orderByDesc('reported_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
