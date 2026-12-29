<?php

namespace App\Repositories\Eloquents;

use App\Enums\MoneyDonationStatus;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Repositories\Contracts\MoneyDonationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class MoneyDonationEloquent implements MoneyDonationInterface
{
    private const MAX_PER_PAGE = 50;

    public function create(array $data): MoneyDonation
    {
        $donation = MoneyDonation::create($data);

        return $donation->load('campaign:id,title,user_id');
    }

    public function findByIdWithRelations(int $id): ?MoneyDonation
    {
        return MoneyDonation::query()
            ->with('campaign:id,title,user_id')
            ->find($id);
    }

    public function findByTransactionCodeForUpdate(string $transactionCode): ?MoneyDonation
    {
        return MoneyDonation::query()
            ->where('transaction_code', $transactionCode)
            ->lockForUpdate()
            ->first();
    }

    public function getByUserId(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return MoneyDonation::query()
            ->with('campaign:id,title,user_id')
            ->where('user_id', $userId)
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getByCampaignId(int $campaignId, int $limit = 50): Collection
    {
        return MoneyDonation::query()
            ->with('user:id,name')
            ->where('campaign_id', $campaignId)
            ->latest()
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function getByCampaignIdPaginated(int $campaignId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return MoneyDonation::query()
            ->with('user:id,name')
            ->where('campaign_id', $campaignId)
            ->when($filters['payment_status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('transaction_code', 'like', "%{$v}%")
                    ->orWhere('donor_name', 'like', "%{$v}%");
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function existsByTransactionCode(string $transactionCode): bool
    {
        return MoneyDonation::withTrashed()
            ->where('transaction_code', $transactionCode)
            ->exists();
    }

    public function update(MoneyDonation $moneyDonation, array $data): MoneyDonation
    {
        $moneyDonation->update($data);

        return $moneyDonation->refresh();
    }

    public function lockCampaignForUpdate(int $campaignId): ?Campaign
    {
        return Campaign::query()
            ->where('id', $campaignId)
            ->lockForUpdate()
            ->first();
    }

    public function incrementCampaignCollectedAndDonorCount(Campaign $campaign, float|string $amount): void
    {
        $campaign->increment('collected_amount', (float) $amount);
        $campaign->increment('donor_count');
    }

    public function expirePending(): int
    {
        return MoneyDonation::query()
            ->where('payment_status', MoneyDonationStatus::Pending->value)
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', now())
            ->update(['payment_status' => MoneyDonationStatus::Expired->value]);
    }
}
