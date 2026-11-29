<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CampaignCommentCollection extends ResourceCollection
{
    public $collects = CampaignCommentResource::class;

    /**
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return CampaignCommentResource::collection($this->collection)->resolve($request);
    }
}
