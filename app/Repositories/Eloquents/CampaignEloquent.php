<?php

namespace App\Repositories\Eloquents;

use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CampaignEloquent implements CampaignInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Campaign
    {
        $campaign = Campaign::create($data);

        return $this->loadRelations($campaign);
    }

    public function findById(int $id): ?Campaign
    {
        return Campaign::with([
            'category',
            'user',
            'itemDonations' => fn ($query) => $query->orderBy('id')->with(['itemCategory', 'itemDonationLocations.location']),
            'locations' => fn ($query) => $query->orderBy('id')->with(['itemDonationLocations.itemDonation']),
        ])->find($id);
    }

    public function findBySlug(string $slug): ?Campaign
    {
        return Campaign::with([
            'category',
            'user',
            'itemDonations' => fn ($query) => $query->orderBy('id')->with([
                'itemCategory',
                'itemDonationLocations' => fn ($allocationQuery) => $allocationQuery
                    ->whereHas('location', fn ($locationQuery) => $locationQuery->where('is_active', true))
                    ->with('location'),
            ]),
            'locations' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('id')
                ->with(['itemDonationLocations.itemDonation']),
        ])->where('slug', $slug)->first();
    }

    private const PUBLIC_STATUSES = ['aktif', 'selesai'];

    private const MAX_PER_PAGE = 50;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        $query = Campaign::with(['category', 'user'])
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('title', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%")
                    ->orWhere('purpose', 'like', "%{$v}%");
            }))
            ->latest();

        return $query->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublic(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $requestedStatus = $filters['status'] ?? null;
        $status = is_string($requestedStatus) && in_array($requestedStatus, self::PUBLIC_STATUSES, true)
            ? $requestedStatus
            : 'aktif';

        $query = Campaign::with(['category', 'user'])
            ->whereIn('status', self::PUBLIC_STATUSES)
            ->where('status', $status)
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('title', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%")
                    ->orWhere('purpose', 'like', "%{$v}%");
            }))
            ->latest();

        return $query->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        $query = Campaign::with(['category'])
            ->where('user_id', $userId)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('title', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%")
                    ->orWhere('purpose', 'like', "%{$v}%");
            }))
            ->latest();

        return $query->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Campaign $campaign, array $data): Campaign
    {
        $campaign->update($data);

        return $this->loadRelations($campaign->refresh());
    }

    public function delete(Campaign $campaign): bool
    {
        return (bool) $campaign->delete();
    }

    public function review(Campaign $campaign, string $status, ?string $adminNotes = null): Campaign
    {
        $campaign->update([
            'status' => $status,
            'admin_notes' => $adminNotes,
            'reviewed_at' => now(),
        ]);

        return $this->loadRelations($campaign->refresh());
    }

    public function loadRelations(Campaign $campaign): Campaign
    {
        return $campaign->load([
            'category',
            'user',
            'itemDonations' => fn ($query) => $query->orderBy('id')->with(['itemCategory', 'itemDonationLocations.location']),
            'locations' => fn ($query) => $query->orderBy('id')->with(['itemDonationLocations.itemDonation']),
        ]);
    }
}
