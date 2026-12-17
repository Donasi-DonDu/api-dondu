<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $userId = $request->user()->id;
        $isDonor = $this->donor_id === $userId;
        $other = $isDonor ? $this->fundraiser : $this->donor;

        return [
            'id' => $this->id,
            'campaign' => [
                'id' => $this->whenLoaded('campaign', fn () => $this->campaign?->id),
                'title' => $this->whenLoaded('campaign', fn () => $this->campaign?->title),
                'poster_url' => $this->whenLoaded('campaign', fn () => $this->fileUrl($this->campaign?->poster_url)),
            ],
            'item_donation' => $this->itemDonation ? [
                'id' => $this->itemDonation->id,
                'title' => $this->itemDonation->title,
            ] : null,
            'participant' => [
                'id' => $this->whenLoaded($isDonor ? 'fundraiser' : 'donor', fn () => $other?->id),
                'name' => $this->whenLoaded($isDonor ? 'fundraiser' : 'donor', fn () => $other?->name),
                'avatar' => $this->whenLoaded($isDonor ? 'fundraiser' : 'donor', fn () => $this->fileUrl($other?->avatar)),
                'is_fundraiser' => $this->whenLoaded($isDonor ? 'fundraiser' : 'donor', fn () => $other?->id === $this->fundraiser_id),
            ],
            'is_fundraiser_inbox' => $this->item_donation_id === null && ! $isDonor,
            'last_message' => $this->whenLoaded('latestMessage', fn () => $this->latestMessage ? MessageResource::make($this->latestMessage) : null),
            'unread_count' => (int) ($this->unread_count ?? 0),
            'is_favorite' => (bool) ($isDonor ? $this->donor_favorite_at : $this->fundraiser_favorite_at),
            'last_message_at' => $this->last_message_at?->toISOString(),
        ];
    }

    private function fileUrl(?string $path): ?string
    {
        if (empty($path) || preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return app(FileStorageInterface::class)->url($path, 'public');
    }
}
