<?php

namespace App\Services;

use App\Models\Campaign;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CampaignEditGuard
{
    public function ensureOwned(Campaign $campaign, int $userId): void
    {
        if ($campaign->user_id !== $userId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }
    }
}
