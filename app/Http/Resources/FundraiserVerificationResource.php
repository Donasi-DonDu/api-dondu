<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundraiserVerificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'fundraiser_status' => $this['user']->fundraiser_status,
            'application' => $this['application']
                ? new FundraiserApplicationResource($this['application'])
                : null,
        ];
    }
}
