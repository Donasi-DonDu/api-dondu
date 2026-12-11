<?php

namespace App\Repositories\Eloquents;

use App\Enums\ItemDonationStatus;
use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\ItemImage;
use App\Repositories\Contracts\ItemDonationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ItemDonationEloquent implements ItemDonationInterface
{
    private const MAX_PER_PAGE = 50;

    /**
     * @return Collection<int, ItemDonation>
     */
    public function getByCampaignId(int $campaignId): Collection
    {
        return ItemDonation::query()
            ->with(['itemCategory', 'allocations.location', 'images'])
            ->where('campaign_id', $campaignId)
            ->orderBy('id')
            ->get();
    }

    public function findByIdAndCampaignId(int $id, int $campaignId): ?ItemDonation
    {
        return ItemDonation::query()
            ->with(['itemCategory', 'allocations.location', 'images'])
            ->where('campaign_id', $campaignId)
            ->find($id);
    }

    public function findByIdWithRelations(int $id): ?ItemDonation
    {
        return ItemDonation::query()
            ->with(['campaign', 'requirement', 'itemCategory', 'allocations.location', 'images'])
            ->find($id);
    }

    public function findByIdForUpdate(int $id): ?ItemDonation
    {
        return ItemDonation::query()
            ->where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    public function getByUserId(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return ItemDonation::query()
            ->with(['campaign', 'requirement', 'allocations.location', 'images'])
            ->where('user_id', $userId)
            ->latest()
            ->paginate($perPage);
    }

    public function countByCampaignId(int $campaignId): int
    {
        return ItemDonation::query()
            ->where('campaign_id', $campaignId)
            ->count();
    }

    public function existsByDonationCode(string $donationCode): bool
    {
        return ItemDonation::withTrashed()
            ->where('donation_code', $donationCode)
            ->exists();
    }

    public function findRequirementForUpdate(int $requirementId): ?CampaignItemRequirement
    {
        return CampaignItemRequirement::query()
            ->with('itemCategory')
            ->where('id', $requirementId)
            ->lockForUpdate()
            ->first();
    }

    public function campaignHasLocation(int $campaignId, int $locationId): bool
    {
        return DB::table('campaign_locations')
            ->where('campaign_id', $campaignId)
            ->where('location_id', $locationId)
            ->exists();
    }

    public function sumPendingQuantityForRequirement(int $requirementId): int
    {
        return (int) ItemDonationLocation::query()
            ->join('item_donations', 'item_donations.id', '=', 'item_donation_locations.item_donation_id')
            ->where('item_donations.requirement_id', $requirementId)
            ->whereNull('item_donations.deleted_at')
            ->whereIn('item_donation_locations.status', [
                ItemDonationStatus::SCHEDULED->value,
                ItemDonationStatus::WAITING_DELIVERY->value,
            ])
            ->sum('item_donation_locations.allocated_quantity');
    }

    public function lockCampaignForUpdate(int $campaignId): ?Campaign
    {
        return Campaign::query()
            ->where('id', $campaignId)
            ->lockForUpdate()
            ->first();
    }

    public function incrementRequirementCollectedQuantity(CampaignItemRequirement $requirement, int $quantity): void
    {
        $requirement->increment('collected_quantity', $quantity);
    }

    public function incrementCampaignDonorCount(Campaign $campaign): void
    {
        $campaign->increment('donor_count');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ItemDonation
    {
        $itemDonation = ItemDonation::create($data);

        return $itemDonation->load(['campaign', 'requirement', 'itemCategory', 'allocations.location', 'images']);
    }

    public function createImage(int $itemDonationId, string $imageUrl, bool $isPrimary = true): ItemImage
    {
        return ItemImage::create([
            'item_donation_id' => $itemDonationId,
            'image_url' => $imageUrl,
            'is_primary' => $isPrimary,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ItemDonation $itemDonation, array $data): ItemDonation
    {
        $itemDonation->update($data);

        return $itemDonation->refresh()->load(['campaign', 'requirement', 'itemCategory', 'allocations.location', 'images']);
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
