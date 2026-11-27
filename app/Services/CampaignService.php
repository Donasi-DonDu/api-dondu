<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\LocationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
            $data['slug'] = $this->generateUniqueSlug($data['title']);
            $data['target_amount'] ??= 0;
            $data['collected_amount'] = 0;
            $data['status'] = 'draft';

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
    public function findBySlug(string $slug): array
    {
        $campaign = $this->campaignRepo->findBySlug($slug);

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
    public function findPublicBySlug(string $slug): array
    {
        $campaign = $this->campaignRepo->findBySlug($slug);

        if (! $campaign || ! in_array($campaign->status, ['aktif', 'selesai'], true)) {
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

            unset($data['status']);

            if ($campaign->status === 'perlu_perbaikan') {
                $data['status'] = 'draft';
            }

            if (isset($data['title']) && $data['title'] !== $campaign->title) {
                $data['slug'] = $this->generateUniqueSlug($data['title'], $id);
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

            if (! in_array($campaign->status, ['draft', 'ditolak', 'perlu_perbaikan'], true)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_submittable'),
                ]);
            }

            if (in_array($campaign->donation_type, ['barang', 'keduanya'], true)) {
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
                'status' => 'menunggu_verifikasi',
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
        if (! in_array($status, ['aktif', 'ditolak', 'perlu_perbaikan'], true)) {
            throw ValidationException::withMessages([
                'status' => trans('campaign.status_invalid'),
            ]);
        }

        return $this->transactionManager->run(function () use ($id, $status, $adminNotes): array {
            $campaign = $this->findById($id)['campaign'];

            if ($campaign->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_pending'),
                ]);
            }

            if ($status === 'aktif') {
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

            $this->campaignRepo->delete($campaign);

            return ['message' => trans('campaign.deleted')];
        });
    }

    private function findOwnedCampaign(int $id, int $userId): Campaign
    {
        $campaign = $this->campaignRepo->findById($id);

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

        return $campaign;
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        $slug = $baseSlug;
        $counter = 1;

        while (($existing = $this->campaignRepo->findBySlug($slug)) && ($ignoreId === null || $existing->id !== $ignoreId)) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
