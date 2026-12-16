<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface MasterDataInterface
{
    public function getCampaignCategories(): Collection;

    public function getItemCategories(): Collection;
}
