<?php

namespace App\Repositories\Eloquents;

use App\Enums\ItemDonationStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\MoneyDonation;
use App\Models\PaymentLog;
use App\Models\UsageReport;
use App\Models\Withdrawal;
use App\Repositories\Contracts\AdminMonitoringInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminMonitoringEloquent implements AdminMonitoringInterface
{
    private const MAX_PER_PAGE = 50;

    public function getItemDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return ItemDonation::query()
            ->with(['user:id,name,email', 'campaign:id,title', 'itemCategory:id,name', 'allocations.location:id,name', 'images'])
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['campaign_id'] ?? null, fn ($q, $v) => $q->where('campaign_id', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('donation_code', 'like', "%{$v}%")
                    ->orWhere('item_name', 'like', "%{$v}%");
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getMoneyDonations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return MoneyDonation::query()
            ->with(['user:id,name,email', 'campaign:id,title'])
            ->when($filters['payment_status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($filters['campaign_id'] ?? null, fn ($q, $v) => $q->where('campaign_id', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('transaction_code', 'like', "%{$v}%")
                    ->orWhere('donor_name', 'like', "%{$v}%");
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getPlatformTransparencySummary(): array
    {
        $totalPaidFunds = (float) MoneyDonation::query()
            ->where('payment_status', MoneyDonationStatus::Paid->value)
            ->sum('amount');

        $totalDisbursedFunds = (float) Withdrawal::query()
            ->where('status', WithdrawalStatus::Disbursed->value)
            ->sum('amount');

        $totalReceivedItems = (int) ItemDonationLocation::query()
            ->whereIn('status', [
                ItemDonationStatus::RECEIVED->value,
                ItemDonationStatus::InDistribution->value,
                ItemDonationStatus::Distributed->value,
            ])
            ->sum('allocated_quantity');

        $totalUsageReports = (int) UsageReport::query()->count();

        return [
            'total_paid_funds' => $totalPaidFunds,
            'total_disbursed_funds' => $totalDisbursedFunds,
            'available_platform_funds' => $totalPaidFunds - $totalDisbursedFunds,
            'total_received_items' => $totalReceivedItems,
            'total_usage_reports' => $totalUsageReports,
        ];
    }

    public function getCampaignTransparencyPaginated(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return Campaign::query()
            ->with('user:id,name')
            ->withCount('usageReports')
            ->withSum([
                'withdrawals as disbursed_amount' => fn ($q) => $q->where('status', WithdrawalStatus::Disbursed->value),
            ], 'amount')
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getPaymentLogs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return PaymentLog::query()
            ->with('moneyDonation:id,transaction_code,amount,payment_status,campaign_id')
            ->when($filters['webhook_status'] ?? null, fn ($q, $v) => $q->where('webhook_status', $v))
            ->when($filters['transaction_code'] ?? null, fn ($q, $v) => $q->whereHas(
                'moneyDonation',
                fn ($sub) => $sub->where('transaction_code', 'like', "%{$v}%")
            ))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
