<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CampaignService
{
    public function __construct(
        private readonly CampaignInterface $campaignRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function create(array $data): array
    {
        return $this->transactionManager->run(function () use ($data) {
            $data['slug'] = $this->generateUniqueSlug($data['title']);
            $data['collected_amount'] = 0;
            $data['status'] = 'draft';

            $campaign = $this->campaignRepo->create($data);

            return ['campaign' => $campaign];
        });
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getAll($filters, $perPage);
    }

    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getByUserId($userId, $filters, $perPage);
    }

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

    public function update(int $id, array $data, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $data, $userId) {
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

    public function submit(int $id, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if (! in_array($campaign->status, ['draft', 'ditolak'], true)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_submittable'),
                ]);
            }

            return ['campaign' => $this->campaignRepo->update($campaign, [
                'status' => 'menunggu_verifikasi',
                'admin_notes' => null,
                'reviewed_at' => null,
            ])];
        });
    }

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

            return ['campaign' => $this->campaignRepo->review($campaign, $status, $adminNotes)];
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

    public function delete(int $id, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $userId) {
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

            $this->campaignRepo->delete($campaign);

            return ['message' => trans('campaign.deleted')];
        });
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        $slug = $baseSlug;
        $counter = 1;

        while ($this->campaignRepo->findBySlug($slug) && ($ignoreId === null || $this->campaignRepo->findBySlug($slug)?->id !== $ignoreId)) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
