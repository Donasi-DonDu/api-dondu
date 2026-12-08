<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ConversationCollection extends ResourceCollection
{
    public $collects = ConversationResource::class;

    /** @return array<int|string, mixed> */
    public function toArray(Request $request): array
    {
        return ConversationResource::collection($this->collection)->resolve($request);
    }
}
