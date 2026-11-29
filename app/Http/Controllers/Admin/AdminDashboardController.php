<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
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
}
