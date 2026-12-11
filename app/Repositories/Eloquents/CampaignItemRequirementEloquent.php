<?php

namespace App\Repositories\Eloquents;

use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use App\Repositories\Contracts\CampaignItemRequirementInterface;
use Illuminate\Database\Eloquent\Collection;

class CampaignItemRequirementEloquent implements CampaignItemRequirementInterface
{
    public function getByCampaignId(int $campaignId): Collection
    {
        return CampaignItemRequirement::query()
            ->with('itemCategory')
            ->where('campaign_id', $campaignId)
            ->orderBy('id')
            ->get();
    }

    public function countByCampaignId(int $campaignId): int
    {
        return CampaignItemRequirement::query()->where('campaign_id', $campaignId)->count();
    }

    public function findCategoryById(int $categoryId): ?ItemCategory
    {
        return ItemCategory::query()->find($categoryId);
    }

    public function existsByCampaignAndCategory(int $campaignId, int $categoryId): bool
    {
        return CampaignItemRequirement::query()
            ->where('campaign_id', $campaignId)
            ->where('item_category_id', $categoryId)
            ->exists();
    }

    public function create(array $data): CampaignItemRequirement
    {
        return CampaignItemRequirement::create($data)->refresh()->load('itemCategory');
    }

    public function update(CampaignItemRequirement $requirement, array $data): CampaignItemRequirement
    {
        $requirement->update($data);

        return $requirement->refresh()->load('itemCategory');
    }

    public function delete(CampaignItemRequirement $requirement): bool
    {
        return (bool) $requirement->delete();
    }
}
