<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class NotificationCollection extends ResourceCollection
{
    public $collects = NotificationResource::class;

    /** @return array<int|string, mixed> */
    public function toArray(Request $request): array
    {
        return NotificationResource::collection($this->collection)->resolve($request);
    }
}
