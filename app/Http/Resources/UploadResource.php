<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UploadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->resource['type'],
            'path' => $this->resource['path'],
            'url' => $this->resource['url'],
            'visibility' => $this->resource['visibility'],
        ];
    }
}
