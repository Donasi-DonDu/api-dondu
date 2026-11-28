<?php

namespace App\Repositories\Eloquents;

use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\Location;
use App\Repositories\Contracts\AdminMasterDataInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AdminMasterDataEloquent implements AdminMasterDataInterface
{
    public function getCampaignCategories(): Collection
    {
        return CampaignCategory::query()->orderBy('id')->get();
    }

    public function findCampaignCategory(int $id): ?CampaignCategory
    {
        return CampaignCategory::query()->find($id);
    }

    public function createCampaignCategory(array $data): CampaignCategory
    {
        return CampaignCategory::create($data);
    }

    public function updateCampaignCategory(CampaignCategory $category, array $data): CampaignCategory
    {
        $category->update($data);

        return $category->refresh();
    }

    public function isCampaignCategoryInUse(int $id): bool
    {
        return Campaign::query()->where('category_id', $id)->exists();
    }

    public function deleteCampaignCategory(CampaignCategory $category): bool
    {
        return (bool) $category->delete();
    }

    public function getItemCategories(): Collection
    {
        return ItemCategory::query()->orderBy('id')->get();
    }

    public function findItemCategory(int $id): ?ItemCategory
    {
        return ItemCategory::query()->find($id);
    }

    public function createItemCategory(array $data): ItemCategory
    {
        return ItemCategory::create($data);
    }

    public function updateItemCategory(ItemCategory $category, array $data): ItemCategory
    {
        $category->update($data);

        return $category->refresh();
    }

    public function isItemCategoryInUse(int $id): bool
    {
        return CampaignItemRequirement::query()->where('item_category_id', $id)->exists()
            || ItemDonation::query()->where('item_category_id', $id)->exists();
    }

    public function deleteItemCategory(ItemCategory $category): bool
    {
        return (bool) $category->delete();
    }

    public function getMasterLocations(): Collection
    {
        return Location::query()->whereNull('campaign_id')->orderBy('id')->get();
    }

    public function findMasterLocation(int $id): ?Location
    {
        return Location::query()->whereNull('campaign_id')->find($id);
    }

    public function createMasterLocation(array $data): Location
    {
        return Location::create(array_merge($data, ['campaign_id' => null]));
    }

    public function updateMasterLocation(Location $location, array $data): Location
    {
        $location->update($data);

        return $location->refresh();
    }

    public function isMasterLocationInUse(int $id): bool
    {
        return DB::table('campaign_locations')->where('location_id', $id)->exists()
            || ItemDonationLocation::query()->where('location_id', $id)->exists();
    }

    public function deleteMasterLocation(Location $location): bool
    {
        return (bool) $location->delete();
    }
}
