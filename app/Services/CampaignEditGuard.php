<?php

namespace App\Services;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CampaignEditGuard
{
    public function ensureOwned(Campaign $campaign, int $userId): void
    {
        if ($campaign->user_id !== $userId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }
    }

    public function ensureEditableGoodsCampaign(Campaign $campaign, int $userId): void
    {
        $this->ensureOwned($campaign, $userId);

        if (! in_array($campaign->status, [CampaignStatus::DRAFT, CampaignStatus::REVISION_NEEDED], true)) {
            throw ValidationException::withMessages([
                'campaign' => trans('campaign.status_not_editable'),
            ]);
        }

        if (! in_array($campaign->donation_type, [DonationType::ITEM, DonationType::BOTH], true)) {
            throw ValidationException::withMessages([
                'donation_type' => trans('campaign.goods_not_enabled'),
            ]);
        }
    }
}
