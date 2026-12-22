<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Enums\FundraiserStatus;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\User;
use App\Repositories\Contracts\AdminDashboardInterface;
use Illuminate\Support\Carbon;

class AdminDashboardEloquent implements AdminDashboardInterface
{
    public function getTotalUsers(): int
    {
        return User::count();
    }

    public function getVerifiedFundraisers(): int
    {
        return FundraiserApplication::where('status', FundraiserStatus::APPROVED->value)->count();
    }

    public function getActiveCampaigns(): int
    {
        return Campaign::where('status', CampaignStatus::ACTIVE->value)->count();
    }

    public function getTotalMoneyCollected(): int
    {
        return (int) MoneyDonation::where('payment_status', 'paid')
            ->sum('amount');
    }

    public function getTotalItemsDonated(): int
    {
        return (int) ItemDonation::query()->sum('quantity');
    }

    public function getPendingCampaignVerifications(): int
    {
        return Campaign::where('status', CampaignStatus::PENDING_VERIFICATION->value)->count();
    }

    public function getPendingFundraiserApplications(): int
    {
        return FundraiserApplication::whereIn('status', [
            FundraiserStatus::PENDING_VERIFICATION->value,
            FundraiserStatus::Pending->value,
        ])->count();
    }

    public function getChartData(Carbon $from, Carbon $to, string $bucket, string $donationType): array
    {
        $labels = $this->labels($from, $to, $bucket);
        $moneyCollected = array_fill_keys($labels, 0.0);
        $itemsDonated = array_fill_keys($labels, 0);

        if (in_array($donationType, ['all', 'money'], true)) {
            MoneyDonation::query()
                ->where('payment_status', 'paid')
                ->whereBetween('paid_at', [$from, $to])
                ->get(['amount', 'paid_at'])
                ->each(function (MoneyDonation $donation) use (&$moneyCollected, $bucket): void {
                    $label = $this->bucketLabel(Carbon::parse($donation->paid_at), $bucket);

                    if (isset($moneyCollected[$label])) {
                        $moneyCollected[$label] += (float) $donation->amount;
                    }
                });
        }

        if (in_array($donationType, ['all', 'item'], true)) {
            ItemDonation::query()
                ->whereBetween('created_at', [$from, $to])
                ->get(['quantity', 'created_at'])
                ->each(function (ItemDonation $donation) use (&$itemsDonated, $bucket): void {
                    $label = $this->bucketLabel(Carbon::parse($donation->created_at), $bucket);

                    if (isset($itemsDonated[$label])) {
                        $itemsDonated[$label] += (int) $donation->quantity;
                    }
                });
        }

        $series = [];

        if (in_array($donationType, ['all', 'money'], true)) {
            $series['money'] = [
                'label' => 'Donasi Uang',
                'unit' => 'IDR',
                'data' => array_values($moneyCollected),
            ];
        }

        if (in_array($donationType, ['all', 'item'], true)) {
            $series['item'] = [
                'label' => 'Donasi Barang',
                'unit' => 'quantity',
                'data' => array_values($itemsDonated),
            ];
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    private function labels(Carbon $from, Carbon $to, string $bucket): array
    {
        $labels = [];
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $labels[] = $this->bucketLabel($cursor, $bucket);
            $cursor = $bucket === 'month'
                ? $cursor->addMonthNoOverflow()->startOfMonth()
                : ($bucket === 'hour' ? $cursor->addHour()->startOfHour() : $cursor->addDay()->startOfDay());
        }

        return $labels;
    }

    private function bucketLabel(Carbon $date, string $bucket): string
    {
        return match ($bucket) {
            'month' => $date->format('Y-m'),
            'hour' => $date->format('Y-m-d H:00'),
            default => $date->format('Y-m-d'),
        };
    }
}
