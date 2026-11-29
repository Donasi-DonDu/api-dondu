<?php

namespace App\Repositories\Eloquents;

use App\Models\CampaignItemRequirement;
use App\Repositories\Contracts\CampaignItemRequirementInterface;
use Illuminate\Database\Eloquent\Collection;

class CampaignItemRequirementEloquent implements CampaignItemRequirementInterface
{
    public function getByCampaignId(int $campaignId): Collection
    {
        return CampaignItemRequirement::query()
            ->where('campaign_id', $campaignId)
            ->orderBy('id')
            ->get();
    }

    public function countByCampaignId(int $campaignId): int
    {
        return CampaignItemRequirement::query()->where('campaign_id', $campaignId)->count();
    }

    public function create(array $data): CampaignItemRequirement
    {
        return CampaignItemRequirement::create($data)->refresh();
    }

    public function update(CampaignItemRequirement $requirement, array $data): CampaignItemRequirement
    {
        $requirement->update($data);

        return $requirement->refresh();
    }

    public function delete(CampaignItemRequirement $requirement): bool
    {
        return (bool) $requirement->delete();
    }
}
