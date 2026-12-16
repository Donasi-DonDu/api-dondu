<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class WithdrawalCollection extends ResourceCollection
{
    public $collects = WithdrawalResource::class;

    public function toArray(Request $request): array
    {
        return WithdrawalResource::collection($this->collection)->resolve($request);
    }
}
