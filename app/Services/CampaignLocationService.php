<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Campaign;
use App\Models\ItemDonationLocation;
use App\Models\Location;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\ItemDonationLocationInterface;
use App\Repositories\Contracts\LocationInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class CampaignLocationService
{
    public function __construct(
        private readonly CampaignInterface $campaignRepo,
        private readonly LocationInterface $locationRepo,
        private readonly ItemDonationInterface $itemDonationRepo,
        private readonly ItemDonationLocationInterface $allocationRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @return Collection<int, Location>
     */
    public function listByCampaign(int $campaignId, int $userId): Collection
    {
        $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);

        return $this->locationRepo->getByCampaignId($campaign->id);
    }

    public function findForCampaign(int $campaignId, int $locationId, int $userId): Location
    {
        $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);

        return $this->findLocationOrFail($locationId, $campaign->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $campaignId, int $userId, array $data): Location
    {
        return $this->transactionManager->run(function () use ($campaignId, $userId, $data): Location {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);

            $allocations = $data['allocations'] ?? [];
            unset($data['allocations']);

            $location = $this->locationRepo->create([
                ...$data,
                'campaign_id' => $campaign->id,
                'is_active' => $data['is_active'] ?? true,
            ]);

            foreach ($allocations as $allocationData) {
                $this->persistAllocation($campaign->id, $location->id, $allocationData);
            }

            $this->resetCampaignToDraftIfRevision($campaign);

            return $this->findLocationOrFail($location->id, $campaign->id);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $campaignId, int $locationId, int $userId, array $data): Location
    {
        return $this->transactionManager->run(function () use ($campaignId, $locationId, $userId, $data): Location {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);
            $location = $this->findLocationOrFail($locationId, $campaign->id);

            $allocations = $data['allocations'] ?? null;
            unset($data['allocations']);

            if ($data !== []) {
                $location = $this->locationRepo->update($location, $data);
            }

            if (is_array($allocations)) {
                foreach ($allocations as $allocationData) {
                    $this->persistAllocation($campaign->id, $location->id, $allocationData);
                }
            }

            $this->resetCampaignToDraftIfRevision($campaign);

            return $this->findLocationOrFail($location->id, $campaign->id);
        });
    }

    public function delete(int $campaignId, int $locationId, int $userId): void
    {
        $this->transactionManager->run(function () use ($campaignId, $locationId, $userId): void {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);
            $location = $this->findLocationOrFail($locationId, $campaign->id);

            $this->allocationRepo->deleteByLocationId($location->id);
            $this->locationRepo->delete($location);

            $this->resetCampaignToDraftIfRevision($campaign);
        });
    }

    /**
     * @return Collection<int, ItemDonationLocation>
     */
    public function listAllocations(int $campaignId, int $locationId, int $userId): Collection
    {
        $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);
        $location = $this->findLocationOrFail($locationId, $campaign->id);

        return $this->allocationRepo->getByLocationId($location->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertAllocation(int $campaignId, int $locationId, int $userId, array $data): ItemDonationLocation
    {
        return $this->transactionManager->run(function () use ($campaignId, $locationId, $userId, $data): ItemDonationLocation {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);
            $location = $this->findLocationOrFail($locationId, $campaign->id);

            $allocation = $this->persistAllocation($campaign->id, $location->id, $data);

            $this->resetCampaignToDraftIfRevision($campaign);

            return $allocation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAllocation(int $campaignId, int $locationId, int $allocationId, int $userId, array $data): ItemDonationLocation
    {
        return $this->transactionManager->run(function () use ($campaignId, $locationId, $allocationId, $userId, $data): ItemDonationLocation {
            $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);

            if (! in_array($campaign->status, ['draft', 'ditolak', 'perlu_perbaikan', 'aktif'], true)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_editable'),
                ]);
            }

            $location = $this->findLocationOrFail($locationId, $campaign->id);
            $allocation = $this->findAllocationOrFail($allocationId, $location->id);

            if (isset($data['allocated_quantity'])) {
                if (! in_array($campaign->status, ['draft', 'ditolak', 'perlu_perbaikan'], true)) {
                    throw ValidationException::withMessages([
                        'campaign' => trans('campaign.not_editable'),
                    ]);
                }

                $this->ensureQuantityWithinTotal(
                    $allocation->item_donation_id,
                    $campaign->id,
                    (int) $data['allocated_quantity'],
                    ($data['status'] ?? $allocation->status) === 'cancelled',
                    $allocation->id
                );
            }

            if (isset($data['status'])) {
                if ($data['status'] === 'received' && ! isset($data['received_at'])) {
                    $data['received_at'] = $allocation->received_at ?? now();
                }

                if ($data['status'] !== 'received') {
                    $data['received_at'] = null;
                }
            }

            $updated = $this->allocationRepo->update($allocation, $data);

            $this->resetCampaignToDraftIfRevision($campaign);

            return $updated;
        });
    }

    public function deleteAllocation(int $campaignId, int $locationId, int $allocationId, int $userId): void
    {
        $this->transactionManager->run(function () use ($campaignId, $locationId, $allocationId, $userId): void {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);
            $location = $this->findLocationOrFail($locationId, $campaign->id);
            $allocation = $this->findAllocationOrFail($allocationId, $location->id);

            $this->allocationRepo->delete($allocation);

            $this->resetCampaignToDraftIfRevision($campaign);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistAllocation(int $campaignId, int $locationId, array $data): ItemDonationLocation
    {
        $itemDonationId = (int) $data['item_donation_id'];
        $existing = $this->allocationRepo->findByItemAndLocation($itemDonationId, $locationId);
        $status = (string) ($data['status'] ?? $existing?->status ?? 'pending');
        $allocatedQuantity = (int) $data['allocated_quantity'];

        $this->ensureQuantityWithinTotal(
            $itemDonationId,
            $campaignId,
            $allocatedQuantity,
            $status === 'cancelled',
            $existing?->id
        );

        $payload = [
            'item_donation_id' => $itemDonationId,
            'location_id' => $locationId,
            'allocated_quantity' => $allocatedQuantity,
            'dropoff_schedule' => $data['dropoff_schedule'] ?? $existing?->dropoff_schedule,
            'status' => $status,
            'received_at' => $status === 'received' ? ($existing?->received_at ?? now()) : null,
        ];

        if ($existing) {
            return $this->allocationRepo->update($existing, $payload);
        }

        return $this->allocationRepo->create($payload);
    }

    private function ensureQuantityWithinTotal(
        int $itemDonationId,
        int $campaignId,
        int $newQuantity,
        bool $isCancelled,
        ?int $excludeAllocationId = null
    ): void {
        $itemDonation = $this->itemDonationRepo->findByIdAndCampaignId($itemDonationId, $campaignId);

        if (! $itemDonation) {
            throw ValidationException::withMessages([
                'item_donation_id' => trans('campaign.item_not_found'),
            ]);
        }

        if ($isCancelled) {
            return;
        }

        $otherAllocated = $this->allocationRepo->sumAllocatedQuantityForItem($itemDonation->id, $excludeAllocationId);

        if (($otherAllocated + $newQuantity) > $itemDonation->total_quantity) {
            throw ValidationException::withMessages([
                'allocated_quantity' => trans('campaign.allocation_exceeds_total'),
            ]);
        }
    }

    private function findGoodsEnabledOwnedCampaign(int $campaignId, int $userId): Campaign
    {
        $campaign = $this->campaignRepo->findById($campaignId);

        if (! $campaign) {
            throw ValidationException::withMessages([
                'campaign' => trans('campaign.not_found'),
            ]);
        }

        if ($campaign->user_id !== $userId) {
            throw ValidationException::withMessages([
                'campaign' => trans('campaign.unauthorized'),
            ]);
        }

        if (! in_array($campaign->donation_type, ['barang', 'keduanya'], true)) {
            throw ValidationException::withMessages([
                'donation_type' => trans('campaign.goods_not_enabled'),
            ]);
        }

        return $campaign;
    }

    private function findEditableGoodsCampaign(int $campaignId, int $userId): Campaign
    {
        $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);

        if (! in_array($campaign->status, ['draft', 'ditolak', 'perlu_perbaikan'], true)) {
            throw ValidationException::withMessages([
                'campaign' => trans('campaign.not_editable'),
            ]);
        }

        return $campaign;
    }

    private function findLocationOrFail(int $locationId, int $campaignId): Location
    {
        $location = $this->locationRepo->findByIdAndCampaignId($locationId, $campaignId);

        if (! $location) {
            throw ValidationException::withMessages([
                'location' => trans('campaign.location_not_found'),
            ]);
        }

        return $location;
    }

    private function findAllocationOrFail(int $allocationId, int $locationId): ItemDonationLocation
    {
        $allocation = $this->allocationRepo->findByIdAndLocationId($allocationId, $locationId);

        if (! $allocation) {
            throw ValidationException::withMessages([
                'allocation' => trans('campaign.allocation_not_found'),
            ]);
        }

        return $allocation;
    }

    private function resetCampaignToDraftIfRevision(Campaign $campaign): void
    {
        if ($campaign->status === 'perlu_perbaikan') {
            $this->campaignRepo->update($campaign, ['status' => 'draft']);
        }
    }
}
