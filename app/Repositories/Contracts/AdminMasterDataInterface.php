<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Models\Location;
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

    public function deleteItemCategory(ItemCategory $category): bool;

    /** @return Collection<int, Location> */
    public function getMasterLocations(): Collection;

    public function findMasterLocation(int $id): ?Location;

    /** @param array<string, mixed> $data */
    public function createMasterLocation(array $data): Location;

    /** @param array<string, mixed> $data */
    public function updateMasterLocation(Location $location, array $data): Location;

    public function isMasterLocationInUse(int $id): bool;

    public function deleteMasterLocation(Location $location): bool;
}
