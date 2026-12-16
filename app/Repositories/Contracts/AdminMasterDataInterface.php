<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Collection;

interface AdminMasterDataInterface
{
    public function getCampaignCategories(): Collection;

    public function findCampaignCategory(int $id): ?CampaignCategory;

    public function createCampaignCategory(array $data): CampaignCategory;

    public function updateCampaignCategory(CampaignCategory $category, array $data): CampaignCategory;

    public function isCampaignCategoryInUse(int $id): bool;

    public function deleteCampaignCategory(CampaignCategory $category): bool;

    public function getItemCategories(): Collection;

    public function findItemCategory(int $id): ?ItemCategory;

    public function createItemCategory(array $data): ItemCategory;

    public function updateItemCategory(ItemCategory $category, array $data): ItemCategory;

    public function isItemCategoryInUse(int $id): bool;

    public function hasChildItemCategories(int $id): bool;

    public function itemCategorySlugExists(string $slug, ?int $ignoreId = null): bool;

    public function deleteItemCategory(ItemCategory $category): bool;
}
