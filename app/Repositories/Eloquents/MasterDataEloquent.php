<?php

namespace App\Repositories\Eloquents;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Repositories\Contracts\MasterDataInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterDataEloquent implements MasterDataInterface
{
    private const ITEM_CATEGORY_COLUMNS = [
        'id',
        'parent_id',
        'name',
        'slug',
        'description',
        'examples',
        'type',
        'unit',
        'default_unit',
        'min_quantity',
        'guidelines',
        'allowed_conditions',
        'requires_expiry',
        'min_expiry_days',
        'requires_medicine_type',
        'icon',
        'sort_order',
        'is_active',
    ];

    public function getCampaignCategories(): Collection
    {
        return CampaignCategory::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon']);
    }

    public function getItemCategories(): Collection
    {
        return ItemCategory::query()
            ->where('is_active', true)
            ->with([
                'children' => static function (HasMany $query): void {
                    $query->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->select(self::ITEM_CATEGORY_COLUMNS);
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(self::ITEM_CATEGORY_COLUMNS);
    }
}
