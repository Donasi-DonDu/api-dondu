<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class UsageReportCollection extends ResourceCollection
{
    public $collects = UsageReportResource::class;

    /**
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return UsageReportResource::collection($this->collection)->resolve($request);
    }
}
