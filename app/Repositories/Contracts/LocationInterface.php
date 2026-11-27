<?php

namespace App\Repositories\Contracts;

use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;

interface LocationInterface
{
    /**
     * @return Collection<int, Location>
     */
    public function getByCampaignId(int $campaignId, bool $onlyActive = false): Collection;

    public function findByIdAndCampaignId(int $id, int $campaignId): ?Location;

    public function countActiveByCampaignId(int $campaignId): int;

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
