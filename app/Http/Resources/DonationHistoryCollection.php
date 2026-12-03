<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class DonationHistoryCollection extends ResourceCollection
{
    public $collects = DonationHistoryResource::class;

    /**
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return DonationHistoryResource::collection($this->collection)->resolve($request);
    }
}
