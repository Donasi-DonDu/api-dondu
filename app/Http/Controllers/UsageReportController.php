<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexUsageReportRequest;
use App\Http\Requests\StoreUsageReportRequest;
use App\Http\Resources\UsageReportCollection;
use App\Http\Resources\UsageReportResource;
use App\Services\UsageReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class UsageReportController extends Controller
{
    public function __construct(private readonly UsageReportService $usageReportService) {}

    public function index(IndexUsageReportRequest $request, int $id): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 15);
            $reports = $this->usageReportService->getByCampaignId($id, $request->user()->id, $perPage);

            return ResponseHelper::success(
                new UsageReportCollection($reports),
                trans('usage_report.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list campaign usage reports.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('usage_report.list_failed'), 500);
        }
    }

    public function store(StoreUsageReportRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->usageReportService->create($id, $request->user()->id, $request->validated());

            return ResponseHelper::success(
                new UsageReportResource($result['usage_report']),
                trans('usage_report.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create usage report.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('usage_report.create_failed'), 500);
        }
    }

    public function publicDisbursements(IndexUsageReportRequest $request): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 15);
            $reports = $this->usageReportService->getPublicDisbursements($perPage);

            return ResponseHelper::success(
                new UsageReportCollection($reports),
                trans('usage_report.disbursements_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list public disbursements.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('usage_report.disbursements_failed'), 500);
        }
    }
}
