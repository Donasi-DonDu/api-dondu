<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\ItemDonationCollection;
use App\Http\Resources\MoneyDonationCollection;
use App\Http\Resources\PaymentLogCollection;
use App\Services\AdminMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function __construct(private readonly AdminMonitoringService $monitoringService) {}

    public function itemDonations(Request $request): JsonResponse
    {
        $filters = array_filter([
            'status' => $request->query('status'),
            'campaign_id' => $request->query('campaign_id'),
            'search' => $request->query('search'),
        ], fn (mixed $v): bool => $v !== null && $v !== '');
        $perPage = (int) $request->query('per_page', 15);

        return ResponseHelper::success(
            new ItemDonationCollection($this->monitoringService->getItemDonations($filters, $perPage)),
            trans('admin.monitoring_success')
        );
    }

    public function moneyDonations(Request $request): JsonResponse
    {
        $filters = array_filter([
            'payment_status' => $request->query('payment_status'),
            'campaign_id' => $request->query('campaign_id'),
            'search' => $request->query('search'),
        ], fn (mixed $v): bool => $v !== null && $v !== '');
        $perPage = (int) $request->query('per_page', 15);

        return ResponseHelper::success(
            new MoneyDonationCollection($this->monitoringService->getMoneyDonations($filters, $perPage)),
            trans('admin.monitoring_success')
        );
    }

    public function monitoring(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 15);
        $result = $this->monitoringService->getMonitoring($perPage);
        $paginator = $result['campaigns'];

        $campaigns = collect($paginator->items())->map(fn ($campaign): array => [
            'id' => $campaign->id,
            'title' => $campaign->title,
            'status' => $campaign->status?->value ?? $campaign->status,
            'donation_type' => $campaign->donation_type?->value ?? $campaign->donation_type,
            'target_amount' => (float) $campaign->target_amount,
            'collected_amount' => (float) $campaign->collected_amount,
            'disbursed_amount' => (float) ($campaign->disbursed_amount ?? 0),
            'usage_reports_count' => (int) ($campaign->usage_reports_count ?? 0),
            'fundraiser' => $campaign->user ? [
                'id' => $campaign->user->id,
                'name' => $campaign->user->name,
            ] : null,
        ])->values()->all();

        return ResponseHelper::success([
            'summary' => $result['summary'],
            'campaigns' => $campaigns,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ], trans('admin.monitoring_success'));
    }

    public function paymentLogs(Request $request): JsonResponse
    {
        $filters = array_filter([
            'webhook_status' => $request->query('webhook_status'),
            'transaction_code' => $request->query('transaction_code'),
        ], fn (mixed $v): bool => $v !== null && $v !== '');
        $perPage = (int) $request->query('per_page', 15);

        return ResponseHelper::success(
            new PaymentLogCollection($this->monitoringService->getPaymentLogs($filters, $perPage)),
            trans('admin.payment_logs_success')
        );
    }
}
