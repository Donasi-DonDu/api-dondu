<?php

namespace App\Repositories\Eloquents;

use App\Models\Campaign;
use App\Models\Location;
use App\Repositories\Contracts\LocationInterface;
use Illuminate\Database\Eloquent\Collection;

class LocationEloquent implements LocationInterface
{
    public function getByCampaign(Campaign $campaign): Collection
    {
        return $campaign->locations()->orderBy('locations.id')->get();
    }

    public function countByCampaign(Campaign $campaign): int
    {
        return $campaign->locations()->count();
    }

    public function findActiveMasterById(int $id): ?Location
    {
        return Location::query()
            ->whereNull('campaign_id')
            ->where('is_active', true)
            ->find($id);
    }

    public function attachToCampaign(Campaign $campaign, int $locationId): void
    {
        $campaign->locations()->syncWithoutDetaching([$locationId]);
    }

    public function detachFromCampaign(Campaign $campaign, int $locationId): void
    {
        $campaign->locations()->detach($locationId);
    }

    public function create(array $data): Location
    {
        return Location::create($data)->refresh();
    }

    public function update(Location $location, array $data): Location
    {
        $location->update($data);

        return $location->refresh();
    }

    public function delete(Location $location): bool
    {
        return (bool) $location->delete();
    }
}
