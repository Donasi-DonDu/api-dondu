<?php

namespace App\Repositories\Contracts;

use App\Models\Campaign;
use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;

interface LocationInterface
{
    /**
     * @return Collection<int, Location>
     */
    public function getByCampaign(Campaign $campaign): Collection;

    public function countByCampaign(Campaign $campaign): int;

    public function findActiveMasterById(int $id): ?Location;

    public function attachToCampaign(Campaign $campaign, int $locationId): void;

    public function detachFromCampaign(Campaign $campaign, int $locationId): void;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Location;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Location $location, array $data): Location;

    public function delete(Location $location): bool;
}
