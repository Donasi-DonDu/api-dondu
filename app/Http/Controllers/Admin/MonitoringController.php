<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAdminItemDonationRequest;
use App\Http\Requests\IndexAdminMoneyDonationRequest;
use App\Http\Requests\IndexAdminMonitoringRequest;
use App\Http\Requests\IndexAdminPaymentLogRequest;
use App\Http\Resources\ItemDonationCollection;
use App\Http\Resources\MoneyDonationCollection;
use App\Http\Resources\MonitoringCampaignResource;
use App\Http\Resources\PaymentLogCollection;
use App\Services\AdminMonitoringService;
use Illuminate\Http\JsonResponse;

class MonitoringController extends Controller
{
    public function __construct(private readonly AdminMonitoringService $monitoringService) {}

    public function itemDonations(IndexAdminItemDonationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $filters = array_filter([
            'status' => $validated['status'] ?? null,
            'item_category_id' => $validated['item_category_id'] ?? null,
            'city' => $validated['city'] ?? null,
            'search' => $validated['search'] ?? null,
        ], fn (mixed $v): bool => $v !== null && $v !== '');
        $perPage = (int) ($validated['per_page'] ?? 15);

        return ResponseHelper::success(
            new ItemDonationCollection($this->monitoringService->getItemDonations($filters, $perPage)),
            trans('admin.monitoring_success')
        );
    }

    public function moneyDonations(IndexAdminMoneyDonationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $filters = array_filter([
            'payment_status' => $validated['payment_status'] ?? null,
            'campaign_id' => $validated['campaign_id'] ?? null,
            'search' => $validated['search'] ?? null,
        ], fn (mixed $v): bool => $v !== null && $v !== '');
        $perPage = (int) ($validated['per_page'] ?? 15);

        return ResponseHelper::success(
            new MoneyDonationCollection($this->monitoringService->getMoneyDonations($filters, $perPage)),
            trans('admin.monitoring_success')
        );
    }

    public function monitoring(IndexAdminMonitoringRequest $request): JsonResponse
    {
        $perPage = (int) ($request->validated()['per_page'] ?? 15);
        $result = $this->monitoringService->getMonitoring($perPage);
        $paginator = $result['campaigns'];

        $pagination = [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];

        return ResponseHelper::success([
            'summary' => $result['summary'],
            'campaigns' => MonitoringCampaignResource::collection($paginator->items())->resolve($request),
            // Deprecated: data.pagination for backward compatibility
            'pagination' => $pagination,
        ], trans('admin.monitoring_success'), 200, ['pagination' => $pagination]);
    }

    public function paymentLogs(IndexAdminPaymentLogRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $filters = array_filter([
            'webhook_status' => $validated['webhook_status'] ?? null,
            'transaction_code' => $validated['transaction_code'] ?? null,
        ], fn (mixed $v): bool => $v !== null && $v !== '');
        $perPage = (int) ($validated['per_page'] ?? 15);

        return ResponseHelper::success(
            new PaymentLogCollection($this->monitoringService->getPaymentLogs($filters, $perPage)),
            trans('admin.payment_logs_success')
        );
    }
}
