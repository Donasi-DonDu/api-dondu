<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Collection;

interface AdminMasterDataInterface
{
    /** @return Collection<int, CampaignCategory> */
    public function getCampaignCategories(): Collection;

    public function findCampaignCategory(int $id): ?CampaignCategory;

    /** @param array<string, mixed> $data */
    public function createCampaignCategory(array $data): CampaignCategory;

    /** @param array<string, mixed> $data */
    public function updateCampaignCategory(CampaignCategory $category, array $data): CampaignCategory;

    public function isCampaignCategoryInUse(int $id): bool;

    public function deleteCampaignCategory(CampaignCategory $category): bool;

    /** @return Collection<int, ItemCategory> */
    public function getItemCategories(): Collection;

    public function findItemCategory(int $id): ?ItemCategory;

    /** @param array<string, mixed> $data */
    public function createItemCategory(array $data): ItemCategory;

    /** @param array<string, mixed> $data */
    public function updateItemCategory(ItemCategory $category, array $data): ItemCategory;

    public function isItemCategoryInUse(int $id): bool;

    public function hasChildItemCategories(int $id): bool;

    public function itemCategorySlugExists(string $slug, ?int $ignoreId = null): bool;

    public function deleteItemCategory(ItemCategory $category): bool;
}
