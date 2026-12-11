<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\UsageReportType;
use App\Enums\WithdrawalStatus;
use App\Models\UsageReport;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\UsageReportInterface;
use App\Repositories\Contracts\WithdrawalInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UsageReportService
{
    public function __construct(
        private readonly UsageReportInterface $usageReportRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly WithdrawalInterface $withdrawalRepo,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function getByCampaignId(int $campaignId, int $fundraiserId, int $perPage = 15): LengthAwarePaginator
    {
        $campaign = $this->campaignRepo->findById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id !== $fundraiserId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }

        return $this->usageReportRepo->getByCampaignId($campaign->id, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{usage_report: UsageReport}
     */
    public function create(int $campaignId, int $fundraiserId, array $data): array
    {
        $campaign = $this->campaignRepo->findById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id !== $fundraiserId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }

        if (! in_array($campaign->status, [CampaignStatus::ACTIVE, CampaignStatus::COMPLETED], true)) {
            throw ValidationException::withMessages([
                'campaign' => [trans('usage_report.campaign_not_eligible')],
            ]);
        }

        $withdrawalId = isset($data['withdrawal_id']) ? (int) $data['withdrawal_id'] : null;

        if ($withdrawalId !== null) {
            $withdrawal = $this->withdrawalRepo->findById($withdrawalId);

            if (
                ! $withdrawal
                || $withdrawal->campaign_id !== $campaign->id
                || $withdrawal->status !== WithdrawalStatus::Disbursed
            ) {
                throw ValidationException::withMessages([
                    'withdrawal_id' => [trans('usage_report.invalid_withdrawal')],
                ]);
            }
        }

        $isMoney = $data['report_type'] === UsageReportType::MONEY->value;

        $report = $this->usageReportRepo->create([
            'campaign_id' => $campaign->id,
            'withdrawal_id' => $withdrawalId,
            'report_type' => $data['report_type'],
            'title' => $data['title'],
            'description' => $data['description'],
            'amount_used' => $isMoney ? $data['amount_used'] : null,
            'items_distributed' => $isMoney ? null : $data['items_distributed'],
            'receipt_image_url' => $data['receipt_image_url'] ?? null,
            'reported_at' => now(),
        ]);

        $this->cacheManager->forgetVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix($campaign->id)
        );

        return ['usage_report' => $report];
    }

    public function getPublicDisbursements(int $perPage = 15): LengthAwarePaginator
    {
        return $this->usageReportRepo->getPublicDisbursements($perPage);
    }
}
