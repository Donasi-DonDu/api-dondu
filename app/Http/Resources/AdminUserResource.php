<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'account_status' => $this->account_status?->value ?? $this->account_status,
            'fundraiser_status' => $this->fundraiser_status?->value ?? $this->fundraiser_status,
            'is_fundraiser' => $this->isFundraiser(),
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];

        if (isset($this->campaigns_count)) {
            $data['campaigns_count'] = (int) $this->campaigns_count;
            $data['money_donations_count'] = (int) ($this->money_donations_count ?? 0);
            $data['item_donations_count'] = (int) ($this->item_donations_count ?? 0);
        }

        return $data;
    }
}
