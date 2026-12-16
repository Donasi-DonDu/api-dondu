<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class MoneyDonationCollection extends ResourceCollection
{
    public $collects = MoneyDonationResource::class;

    public function toArray(Request $request): array
    {
        return MoneyDonationResource::collection($this->collection)->resolve($request);
    }
}
