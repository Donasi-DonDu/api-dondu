<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PaymentLogCollection extends ResourceCollection
{
    public $collects = PaymentLogResource::class;

    /** @return array<int|string, mixed> */
    public function toArray(Request $request): array
    {
        return PaymentLogResource::collection($this->collection)->resolve($request);
    }
}
