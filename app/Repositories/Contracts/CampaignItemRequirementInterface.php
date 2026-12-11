<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Collection;

interface CampaignItemRequirementInterface
{
    /**
     * @return Collection<int, CampaignItemRequirement>
     */
    public function getByCampaignId(int $campaignId): Collection;

    public function countByCampaignId(int $campaignId): int;

    public function findCategoryById(int $categoryId): ?ItemCategory;

    public function existsByCampaignAndCategory(int $campaignId, int $categoryId): bool;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CampaignItemRequirement;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CampaignItemRequirement $requirement, array $data): CampaignItemRequirement;

    public function delete(CampaignItemRequirement $requirement): bool;
}
