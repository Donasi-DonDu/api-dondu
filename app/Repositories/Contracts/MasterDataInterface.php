<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Collection;

interface MasterDataInterface
{
    /**
     * @return Collection<int, CampaignCategory>
     */
    public function getCampaignCategories(): Collection;

    /**
     * @return Collection<int, ItemCategory>
     */
    public function getItemCategories(): Collection;
}
