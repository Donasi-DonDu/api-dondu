<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Enums\ItemDonationStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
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
            'itemRequirements' => fn ($query) => $query->with('itemCategory')->orderBy('id'),
            'locations' => fn ($query) => $query->orderBy('locations.id'),
        ])->find($id);
    }

    public function findPublicById(int $id, ?int $userId = null): ?Campaign
    {
        return Campaign::with([
            'category',
            'user' => fn ($query) => $query
                ->select(['users.id', 'users.name', 'users.phone', 'users.role', 'users.fundraiser_status'])
                ->withCount('campaigns'),
            'itemRequirements' => fn ($query) => $query->with('itemCategory')->orderBy('id'),
            'locations' => fn ($query) => $query->orderBy('id'),
            'comments' => fn ($query) => $query
                ->whereNull('parent_id')
                ->with([
                    'user:id,name,avatar',
                    'campaign:id,user_id',
                    'replies' => fn ($replyQuery) => $replyQuery
                        ->with(['user:id,name,avatar', 'campaign:id,user_id'])
                        ->orderBy('created_at', 'asc'),
                ])
                ->latest()
                ->limit(10),
            'itemDonations' => fn ($query) => $query
                ->whereIn('status', [
                    ItemDonationStatus::RECEIVED->value,
                    ItemDonationStatus::InDistribution->value,
                    ItemDonationStatus::Distributed->value,
                ])
                ->with([
                    'user:id,name',
                    'donationLocations' => fn ($locQuery) => $locQuery
                        ->whereIn('status', [
                            ItemDonationStatus::RECEIVED->value,
                            ItemDonationStatus::InDistribution->value,
                            ItemDonationStatus::Distributed->value,
                        ])
                        ->with('location:id,name')
                        ->orderByDesc('received_at'),
                ])
                ->latest()
                ->limit(10),
            'moneyDonations' => fn ($query) => $query
                ->where('payment_status', MoneyDonationStatus::Paid->value)
                ->with('user:id,name')
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->limit(10),
            'withdrawals' => fn ($query) => $query
                ->where('status', WithdrawalStatus::Disbursed->value)
                ->orderByDesc('processed_at')
                ->orderByDesc('id')
                ->limit(10),
            'usageReports' => fn ($query) => $query
                ->orderByDesc('reported_at')
                ->orderByDesc('id')
                ->limit(10),
        ])
            ->withCount('comments')
            ->when($userId !== null, fn ($query) => $query->withExists([
                'bookmarks as is_bookmarked' => fn ($bookmarkQuery) => $bookmarkQuery->where('user_id', $userId),
            ]))
            ->where('status', CampaignStatus::ACTIVE->value)
            ->find($id);
    }

    private const MAX_PER_PAGE = 50;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        $query = Campaign::with(['category', 'user:id,name,role,fundraiser_status'])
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
        $userId = isset($filters['user_id']) ? (int) $filters['user_id'] : null;
        $sort = $filters['sort'] ?? 'latest';

        $query = Campaign::with(['category', 'user:id,name,role,fundraiser_status'])
            ->when($userId !== null, fn ($q) => $q->withExists([
                'bookmarks as is_bookmarked' => fn ($bookmarkQuery) => $bookmarkQuery->where('user_id', $userId),
            ]))
            ->where('status', CampaignStatus::ACTIVE->value)
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['donation_type'] ?? null, fn ($q, $v) => $q->where('donation_type', $v))
            ->when($filters['city'] ?? null, fn ($q, $v) => $q->whereHas('locations', fn ($loc) => $loc->where('city', $v)))
            ->when($filters['location_id'] ?? null, fn ($q, $v) => $q->whereHas('locations', fn ($loc) => $loc->where('locations.id', $v)))
            ->when($filters['exclude_id'] ?? null, fn ($q, $v) => $q->where('id', '!=', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('title', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%");
            }));

        match ($sort) {
            'ending_soon' => $query->whereDate('end_date', '>=', now()->toDateString())->orderBy('end_date', 'asc'),
            'most_funded' => $query->orderByDesc('collected_amount'),
            'most_donors' => $query->orderByDesc('donor_count'),
            default => $query->latest(),
        };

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
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', (int) $v))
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
            'itemRequirements' => fn ($query) => $query->with('itemCategory')->orderBy('id'),
            'locations' => fn ($query) => $query->orderBy('locations.id'),
        ]);
    }
}
