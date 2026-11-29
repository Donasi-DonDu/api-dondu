<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminDashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_users' => $this['total_users'],
            'verified_fundraisers' => $this['verified_fundraisers'],
            'active_campaigns' => $this['active_campaigns'],
            'total_money_collected' => (float) $this['total_money_collected'],
            'total_items_donated' => (int) $this['total_items_donated'],
            'verification_queue' => [
                'pending_campaigns' => $this['verification_queue']['pending_campaigns'],
                'pending_fundraiser_applications' => $this['verification_queue']['pending_fundraiser_applications'],
            ],
        ];
    }
}
