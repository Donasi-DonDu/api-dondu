<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ItemDonationCollection extends ResourceCollection
{
    public $collects = ItemDonationResource::class;

    /**
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ItemDonationResource::collection($this->collection)->resolve($request);
    }
}
