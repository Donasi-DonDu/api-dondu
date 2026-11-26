<?php

namespace App\Repositories\Eloquents;

use App\Models\ItemDonation;
use App\Repositories\Contracts\ItemDonationInterface;
use Illuminate\Database\Eloquent\Collection;

class ItemDonationEloquent implements ItemDonationInterface
{
    /**
     * @return Collection<int, ItemDonation>
     */
    public function getByCampaignId(int $campaignId): Collection
    {
        return ItemDonation::query()
            ->with(['itemCategory', 'itemDonationLocations.location'])
            ->where('campaign_id', $campaignId)
            ->orderBy('id')
            ->get();
    }

    public function findByIdAndCampaignId(int $id, int $campaignId): ?ItemDonation
    {
        return ItemDonation::query()
            ->with(['itemCategory', 'itemDonationLocations.location'])
            ->where('campaign_id', $campaignId)
            ->find($id);
    }

    public function countByCampaignId(int $campaignId): int
    {
        return ItemDonation::query()
            ->where('campaign_id', $campaignId)
            ->count();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ItemDonation
    {
        $itemDonation = ItemDonation::create($data);

        return $itemDonation->load(['itemCategory', 'itemDonationLocations.location']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ItemDonation $itemDonation, array $data): ItemDonation
    {
        $itemDonation->update($data);

        return $itemDonation->refresh()->load(['itemCategory', 'itemDonationLocations.location']);
    }

    public function delete(ItemDonation $itemDonation): bool
    {
        return (bool) $itemDonation->delete();
    }

    public function markVerifiedByCampaignId(int $campaignId): int
    {
        return ItemDonation::query()
            ->where('campaign_id', $campaignId)
            ->where('status', 'pending')
            ->update(['status' => 'verified']);
    }
}
