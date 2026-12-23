<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canViewSensitiveDetails = $viewer !== null
            && ($viewer->isAdmin() || (int) $viewer->id === (int) $this->user_id);

        return [
            'id' => $this->id,
            'campaign_id' => $this->campaign_id,
            'user_id' => $this->user_id,
            'amount' => (float) $this->amount,
            'bank_name' => $this->when($canViewSensitiveDetails, $this->bank_name),
            'bank_account_number' => $this->when($canViewSensitiveDetails, $this->bank_account_number),
            'bank_account_name' => $this->when($canViewSensitiveDetails, $this->bank_account_name),
            'purpose_note' => $this->purpose_note,
            'proof_transfer_url' => $this->when($canViewSensitiveDetails, fn (): ?string => $this->resolveUrl($this->proof_transfer_url)),
            'transfer_reference' => $this->when($canViewSensitiveDetails, $this->transfer_reference),
            'status' => $this->status?->value ?? $this->status,
            'admin_notes' => $this->when($canViewSensitiveDetails, $this->admin_notes),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'processed_at' => $this->processed_at?->toISOString(),
            'campaign' => $this->whenLoaded('campaign', fn (): ?array => $this->campaign ? [
                'id' => $this->campaign->id,
                'title' => $this->campaign->title,
            ] : null),
            'user' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function resolveUrl(?string $path): ?string
    {
        if (empty($path) || preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return app(FileStorageInterface::class)->url($path, 'private');
    }
}
