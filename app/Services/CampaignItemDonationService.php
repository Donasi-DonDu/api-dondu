<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Campaign;
use App\Models\ItemDonation;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\ItemDonationLocationInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class CampaignItemDonationService
{
    public function __construct(
        private readonly CampaignInterface $campaignRepo,
        private readonly ItemDonationInterface $itemDonationRepo,
        private readonly ItemDonationLocationInterface $allocationRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @return Collection<int, ItemDonation>
     */
    public function listByCampaign(int $campaignId, int $userId): Collection
    {
        $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);

        return $this->itemDonationRepo->getByCampaignId($campaign->id);
    }

    public function findForCampaign(int $campaignId, int $itemId, int $userId): ItemDonation
    {
        $campaign = $this->findGoodsEnabledOwnedCampaign($campaignId, $userId);

        return $this->findItemOrFail($itemId, $campaign->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $campaignId, int $userId, array $data): ItemDonation
    {
        return $this->transactionManager->run(function () use ($campaignId, $userId, $data): ItemDonation {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);

            $itemDonation = $this->itemDonationRepo->create([
                ...$data,
                'user_id' => $userId,
                'campaign_id' => $campaign->id,
                'status' => 'pending',
            ]);

            $this->resetCampaignToDraftIfRevision($campaign);

            return $itemDonation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $campaignId, int $itemId, int $userId, array $data): ItemDonation
    {
        return $this->transactionManager->run(function () use ($campaignId, $itemId, $userId, $data): ItemDonation {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);
            $itemDonation = $this->findItemOrFail($itemId, $campaign->id);

            if (isset($data['total_quantity'])) {
                $allocatedQuantity = $this->allocationRepo->sumAllocatedQuantityForItem($itemDonation->id);

                if ((int) $data['total_quantity'] < $allocatedQuantity) {
                    throw ValidationException::withMessages([
                        'total_quantity' => trans('campaign.item_quantity_below_allocated'),
                    ]);
                }
            }

            $updatedItem = $this->itemDonationRepo->update($itemDonation, $data);

            $this->resetCampaignToDraftIfRevision($campaign);

            return $updatedItem;
        });
    }

    public function delete(int $campaignId, int $itemId, int $userId): void
    {
        $this->transactionManager->run(function () use ($campaignId, $itemId, $userId): void {
            $campaign = $this->findEditableGoodsCampaign($campaignId, $userId);
            $itemDonation = $this->findItemOrFail($itemId, $campaign->id);

            $this->allocationRepo->deleteByItemDonationId($itemDonation->id);
            $this->itemDonationRepo->delete($itemDonation);

            $this->resetCampaignToDraftIfRevision($campaign);
        });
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

    private function findItemOrFail(int $itemId, int $campaignId): ItemDonation
    {
        $itemDonation = $this->itemDonationRepo->findByIdAndCampaignId($itemId, $campaignId);

        if (! $itemDonation) {
            throw ValidationException::withMessages([
                'item_donation' => trans('campaign.item_not_found'),
            ]);
        }

        return $itemDonation;
    }

    private function resetCampaignToDraftIfRevision(Campaign $campaign): void
    {
        if ($campaign->status === 'perlu_perbaikan') {
            $this->campaignRepo->update($campaign, ['status' => 'draft']);
        }
    }
}
