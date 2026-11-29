<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settingService) {}

    public function index(): JsonResponse
    {
        return ResponseHelper::success(
            $this->settingService->getAll(),
            trans('admin.settings_list_success')
        );
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $settings = $this->settingService->updateMany(
            $request->validated()['settings'],
            $request->user()->id
        );

        return ResponseHelper::success($settings, trans('admin.settings_updated'));
    }
}
