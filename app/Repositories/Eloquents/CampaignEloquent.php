<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CampaignEloquent implements CampaignInterface
{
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
        ])->find($id);
    }

    public function findPublicById(int $id, ?int $userId = null): ?Campaign
    {
        $campaign = Campaign::with([
            'category',
            'user' => fn ($query) => $query
                ->select(['users.id', 'users.name', 'users.role', 'users.fundraiser_status'])
                ->withCount('campaigns'),
            'comments' => fn ($query) => $query
                ->whereNull('parent_id')
                ->withCount('replies')
                ->with([
                    'user:id,name,avatar',
                    'campaign:id,user_id',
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
            ->whereDate('end_date', '>=', now()->toDateString())
            ->find($id);

        if ($campaign !== null && $campaign->relationLoaded('comments')) {
            $campaign->comments->each(function ($comment): void {
                $comment->setRelation('replies', $comment->replies()
                    ->with(['user:id,name,avatar', 'campaign:id,user_id'])
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->limit(10)
                    ->get());
            });
        }

        return $campaign;
    }

    private const MAX_PER_PAGE = 50;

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
            ->whereDate('end_date', '>=', now()->toDateString())
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['donation_type'] ?? null, fn ($q, $v) => $q->where('donation_type', $v))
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
        ]);
    }

    public function hasOpenCampaignsForUser(int $userId): bool
    {
        return Campaign::query()
            ->where('user_id', $userId)
            ->whereIn('status', [
                CampaignStatus::DRAFT->value,
                CampaignStatus::PENDING_VERIFICATION->value,
                CampaignStatus::REVISION_NEEDED->value,
                CampaignStatus::ACTIVE->value,
            ])
            ->exists();
    }
}
