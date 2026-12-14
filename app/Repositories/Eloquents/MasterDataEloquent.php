<?php

namespace App\Repositories\Eloquents;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Repositories\Contracts\MasterDataInterface;
use Illuminate\Database\Eloquent\Collection;

class MasterDataEloquent implements MasterDataInterface
{
    public function getCampaignCategories(): Collection
    {
        return CampaignCategory::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon']);
    }

    public function getItemCategories(): Collection
    {
        return ItemCategory::query()
            ->orderBy('id')
            ->get([
                'id',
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
            ]);
    }
}
