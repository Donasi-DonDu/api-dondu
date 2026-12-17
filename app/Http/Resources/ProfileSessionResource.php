<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'],
            'device_name' => $this['device_name'],
            'created_at' => $this['created_at'],
            'last_used_at' => $this['last_used_at'],
            'is_current' => $this['is_current'],
            'token_type' => $this['token_type'],
        ];
    }
}
