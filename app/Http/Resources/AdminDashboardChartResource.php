<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminDashboardChartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'period' => $this['period'],
            'donation_type' => $this['donation_type'],
            'from' => $this['from'],
            'to' => $this['to'],
            'labels' => $this['labels'],
            'series' => $this['series'],
        ];
    }
}
