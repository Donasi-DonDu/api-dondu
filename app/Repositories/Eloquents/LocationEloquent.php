<?php

namespace App\Repositories\Eloquents;

use App\Models\Location;
use App\Repositories\Contracts\LocationInterface;
use Illuminate\Database\Eloquent\Collection;

class LocationEloquent implements LocationInterface
{
    /**
     * @return Collection<int, Location>
     */
    public function getByCampaignId(int $campaignId, bool $onlyActive = false): Collection
    {
        return Location::query()
            ->with(['itemDonationLocations.itemDonation'])
            ->where('campaign_id', $campaignId)
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('id')
            ->get();
    }

    public function findByIdAndCampaignId(int $id, int $campaignId): ?Location
    {
        return Location::query()
            ->with(['itemDonationLocations.itemDonation'])
            ->where('campaign_id', $campaignId)
            ->find($id);
    }

    public function countActiveByCampaignId(int $campaignId): int
    {
        return Location::query()
            ->where('campaign_id', $campaignId)
            ->where('is_active', true)
            ->count();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Location
    {
        $location = Location::create($data);

        return $location->load(['itemDonationLocations.itemDonation']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Location $location, array $data): Location
    {
        $location->update($data);

        return $location->refresh()->load(['itemDonationLocations.itemDonation']);
    }

    public function delete(Location $location): bool
    {
        return (bool) $location->delete();
    }
}
