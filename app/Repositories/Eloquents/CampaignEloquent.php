<?php

namespace App\Repositories\Eloquents;

use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CampaignEloquent implements CampaignInterface
{
    public function create(array $data): Campaign
    {
        return Campaign::create($data);
    }

    public function findById(int $id): ?Campaign
    {
        return Campaign::with(['category', 'user'])->find($id);
    }

    public function findBySlug(string $slug): ?Campaign
    {
        return Campaign::with(['category', 'user'])->where('slug', $slug)->first();
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Campaign::with(['category', 'user'])
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v) {
                $sub->where('title', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%")
                    ->orWhere('purpose', 'like', "%{$v}%");
            }))
            ->latest();

        return $query->paginate($perPage);
    }

    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Campaign::with(['category'])
            ->where('user_id', $userId)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v) {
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

        return $campaign->refresh();
    }

    public function delete(Campaign $campaign): bool
    {
        return $campaign->delete();
    }

    public function review(Campaign $campaign, string $status, ?string $adminNotes = null): Campaign
    {
        $campaign->update([
            'status' => $status,
            'admin_notes' => $adminNotes,
            'reviewed_at' => now(),
        ]);

        return $campaign->refresh();
    }
}
