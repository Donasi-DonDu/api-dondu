<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAdminDashboardChartRequest;
use App\Http\Resources\AdminDashboardChartResource;
use App\Http\Resources\AdminDashboardResource;
use App\Services\AdminDashboardService;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboardService) {}

    public function __invoke()
    {
        return ResponseHelper::success(new AdminDashboardResource(
            $this->dashboardService->getDashboardData()
        ), trans('admin.dashboard_retrieved'));
    }

    public function chart(IndexAdminDashboardChartRequest $request)
    {
        return ResponseHelper::success(new AdminDashboardChartResource(
            $this->dashboardService->getChartData(
                $request->validated('period') ?? 'month',
                $request->validated('donation_type') ?? 'all',
            )
        ), trans('admin.dashboard_chart_retrieved'));
    }
}
