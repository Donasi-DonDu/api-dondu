<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PublicCampaignCollection extends ResourceCollection
{
    public $collects = PublicCampaignResource::class;

    /**
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return PublicCampaignResource::collection($this->collection)->resolve($request);
    }
}
