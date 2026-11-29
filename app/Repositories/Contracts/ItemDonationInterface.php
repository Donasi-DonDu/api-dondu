<?php

namespace App\Repositories\Contracts;

use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemDonation;
use App\Models\ItemImage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ItemDonationInterface
{
    /**
     * @return Collection<int, ItemDonation>
     */
    public function getByCampaignId(int $campaignId): Collection;

    public function findByIdAndCampaignId(int $id, int $campaignId): ?ItemDonation;

    public function findByIdWithRelations(int $id): ?ItemDonation;

    public function findByIdForUpdate(int $id): ?ItemDonation;

    public function getByUserId(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function countByCampaignId(int $campaignId): int;

    public function existsByDonationCode(string $donationCode): bool;

    public function findRequirementForUpdate(int $requirementId): ?CampaignItemRequirement;

    public function campaignHasLocation(int $campaignId, int $locationId): bool;

    public function sumPendingQuantityForRequirement(int $requirementId): int;

    public function lockCampaignForUpdate(int $campaignId): ?Campaign;

    public function incrementRequirementCollectedQuantity(CampaignItemRequirement $requirement, int $quantity): void;

    public function incrementCampaignDonorCount(Campaign $campaign): void;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ItemDonation;

    public function createImage(int $itemDonationId, string $imageUrl, bool $isPrimary = true): ItemImage;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ItemDonation $itemDonation, array $data): ItemDonation;

    public function delete(ItemDonation $itemDonation): bool;

    public function markVerifiedByCampaignId(int $campaignId): int;
}
