<?php

namespace App\Repositories\Contracts;

use App\Models\ItemDonation;
use Illuminate\Database\Eloquent\Collection;

interface ItemDonationInterface
{
    /**
     * @return Collection<int, ItemDonation>
     */
    public function getByCampaignId(int $campaignId): Collection;

    public function findByIdAndCampaignId(int $id, int $campaignId): ?ItemDonation;

    public function countByCampaignId(int $campaignId): int;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ItemDonation;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ItemDonation $itemDonation, array $data): ItemDonation;

    public function delete(ItemDonation $itemDonation): bool;

    public function markVerifiedByCampaignId(int $campaignId): int;
}
