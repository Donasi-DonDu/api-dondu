<?php

namespace App\Repositories\Eloquents;

use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Repositories\Contracts\AdminMasterDataInterface;
use Illuminate\Database\Eloquent\Collection;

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
        // M-9: Use withTrashed() so soft-deleted categories cannot be deleted
        return Campaign::withTrashed()->where('category_id', $id)->exists();
    }

    public function deleteCampaignCategory(CampaignCategory $category): bool
    {
        return (bool) $category->delete();
    }

    public function getItemCategories(): Collection
    {
        return ItemCategory::query()
            ->with(['parent:id,name,slug', 'children'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function findItemCategory(int $id): ?ItemCategory
    {
        return ItemCategory::query()
            ->with(['parent:id,name,slug', 'children'])
            ->find($id);
    }

    public function createItemCategory(array $data): ItemCategory
    {
        return ItemCategory::create($data)->load(['parent:id,name,slug', 'children']);
    }

    public function updateItemCategory(ItemCategory $category, array $data): ItemCategory
    {
        $category->update($data);

        return $category->refresh()->load(['parent:id,name,slug', 'children']);
    }

    public function isItemCategoryInUse(int $id): bool
    {
        return ItemDonation::withTrashed()->where('item_category_id', $id)->exists();
    }

    public function hasChildItemCategories(int $id): bool
    {
        // M-9: Use withTrashed() so soft-deleted child categories prevent parent deletion
        return ItemCategory::withTrashed()->where('parent_id', $id)->exists();
    }

    public function itemCategorySlugExists(string $slug, ?int $ignoreId = null): bool
    {
        return ItemCategory::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function deleteItemCategory(ItemCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
