<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\LocationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CampaignService
{
    public function __construct(
        private readonly CampaignInterface $campaignRepo,
        private readonly ItemDonationInterface $itemDonationRepo,
        private readonly LocationInterface $locationRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{campaign: Campaign}
     */
    public function create(array $data): array
    {
        return $this->transactionManager->run(function () use ($data): array {
            $data['target_amount'] ??= 0;
            $data['collected_amount'] = 0;
            $data['donor_count'] = 0;
            $data['status'] = CampaignStatus::DRAFT->value;

            $campaign = $this->campaignRepo->create($data);

            return ['campaign' => $campaign];
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getAll($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublic(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getPublic($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getByUserId($userId, $filters, $perPage);
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function findById(int $id): array
    {
        $campaign = $this->campaignRepo->findById($id);

        if (! $campaign) {
            throw ValidationException::withMessages([
                'campaign' => trans('campaign.not_found'),
            ]);
        }

        return ['campaign' => $campaign];
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function findOwnedById(int $id, int $userId): array
    {
        return ['campaign' => $this->findOwnedCampaign($id, $userId)];
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function findPublicById(int $id): array
    {
        $campaign = $this->campaignRepo->findById($id);

        if (! $campaign || ! in_array($campaign->status, [CampaignStatus::ACTIVE, CampaignStatus::COMPLETED], true)) {
            throw ValidationException::withMessages([
                'campaign' => trans('campaign.not_found'),
            ]);
        }

        return ['campaign' => $campaign];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{campaign: Campaign}
     */
    public function update(int $id, array $data, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $data, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if (! in_array($campaign->status, [CampaignStatus::DRAFT->value, CampaignStatus::REVISION_NEEDED->value], true)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.status_not_editable'),
                ]);
            }

            unset($data['status']);

            if ($campaign->status === CampaignStatus::REVISION_NEEDED) {
                $data['status'] = CampaignStatus::DRAFT->value;
            }

            $campaign = $this->campaignRepo->update($campaign, $data);

            return ['campaign' => $campaign];
        });
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function submit(int $id, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if (! in_array($campaign->status, [CampaignStatus::DRAFT->value, CampaignStatus::REJECTED->value, CampaignStatus::REVISION_NEEDED->value], true)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_submittable'),
                ]);
            }

            if (in_array($campaign->donation_type, [DonationType::ITEM, DonationType::BOTH], true)) {
                if ($this->itemDonationRepo->countByCampaignId($campaign->id) === 0) {
                    throw ValidationException::withMessages([
                        'items' => trans('campaign.items_required_before_submit'),
                    ]);
                }

                if ($this->locationRepo->countActiveByCampaignId($campaign->id) === 0) {
                    throw ValidationException::withMessages([
                        'locations' => trans('campaign.locations_required_before_submit'),
                    ]);
                }
            }

            return ['campaign' => $this->campaignRepo->update($campaign, [
                'status' => CampaignStatus::PENDING_VERIFICATION->value,
                'admin_notes' => null,
                'reviewed_at' => null,
            ])];
        });
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function review(int $id, string $status, ?string $adminNotes = null): array
    {
        if (! in_array($status, [CampaignStatus::ACTIVE->value, CampaignStatus::REJECTED->value, CampaignStatus::REVISION_NEEDED->value], true)) {
            throw ValidationException::withMessages([
                'status' => trans('campaign.status_invalid'),
            ]);
        }

        return $this->transactionManager->run(function () use ($id, $status, $adminNotes): array {
            $campaign = $this->findById($id)['campaign'];

            if ($campaign->status !== CampaignStatus::PENDING_VERIFICATION->value) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_pending'),
                ]);
            }

            if ($status === CampaignStatus::ACTIVE->value) {
                $this->itemDonationRepo->markVerifiedByCampaignId($campaign->id);
            }

            return ['campaign' => $this->campaignRepo->review($campaign, $status, $adminNotes)];
        });
    }

    /**
     * @return array{message: string}
     */
    public function delete(int $id, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if ($campaign->status !== CampaignStatus::DRAFT->value) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.only_draft_deletable'),
                ]);
            }

            $this->campaignRepo->delete($campaign);

            return ['message' => trans('campaign.deleted')];
        });
    }

    private function findOwnedCampaign(int $id, int $userId): Campaign
    {
        $campaign = $this->campaignRepo->findById($id);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id !== $userId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }

        return $campaign;
    }
}
