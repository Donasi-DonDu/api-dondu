<?php

namespace App\Repositories\Eloquents;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Models\Location;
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
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'unit', 'icon']);
    }

    public function getActiveMasterLocations(): Collection
    {
        return Location::query()
            ->whereNull('campaign_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'address',
                'city',
                'latitude',
                'longitude',
                'pic_name',
                'pic_phone',
                'operational_hours',
                'is_active',
            ]);
    }
}
