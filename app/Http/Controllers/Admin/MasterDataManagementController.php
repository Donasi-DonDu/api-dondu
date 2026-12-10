<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCampaignCategoryRequest;
use App\Http\Requests\StoreItemCategoryRequest;
use App\Http\Requests\StoreMasterLocationRequest;
use App\Http\Requests\UpdateCampaignCategoryRequest;
use App\Http\Requests\UpdateItemCategoryRequest;
use App\Http\Requests\UpdateMasterLocationRequest;
use App\Http\Resources\CampaignCategoryResource;
use App\Http\Resources\ItemCategoryResource;
use App\Http\Resources\LocationResource;
use App\Services\AdminMasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataManagementController extends Controller
{
    public function __construct(private readonly AdminMasterDataService $masterDataService) {}

    public function indexCampaignCategories(): JsonResponse
    {
        return ResponseHelper::success(
            CampaignCategoryResource::collection($this->masterDataService->getCampaignCategories()),
            trans('admin.category_list_success')
        );
    }

    public function storeCampaignCategory(StoreCampaignCategoryRequest $request): JsonResponse
    {
        $category = $this->masterDataService->createCampaignCategory($request->validated());

        return ResponseHelper::success(new CampaignCategoryResource($category), trans('admin.category_created'), 201);
    }

    public function updateCampaignCategory(UpdateCampaignCategoryRequest $request, int $id): JsonResponse
    {
        $category = $this->masterDataService->updateCampaignCategory($id, $request->validated());

        return ResponseHelper::success(new CampaignCategoryResource($category), trans('admin.category_updated'));
    }

    public function destroyCampaignCategory(Request $request, int $id): JsonResponse
    {
        $this->masterDataService->deleteCampaignCategory($id, $request->user()->id);

        return ResponseHelper::success(null, trans('admin.category_deleted'));
    }

    public function indexItemCategories(): JsonResponse
    {
        return ResponseHelper::success(
            ItemCategoryResource::collection($this->masterDataService->getItemCategories()),
            trans('admin.category_list_success')
        );
    }

    public function storeItemCategory(StoreItemCategoryRequest $request): JsonResponse
    {
        $category = $this->masterDataService->createItemCategory($request->validated());

        return ResponseHelper::success(new ItemCategoryResource($category), trans('admin.category_created'), 201);
    }

    public function updateItemCategory(UpdateItemCategoryRequest $request, int $id): JsonResponse
    {
        $category = $this->masterDataService->updateItemCategory($id, $request->validated());

        return ResponseHelper::success(new ItemCategoryResource($category), trans('admin.category_updated'));
    }

    public function destroyItemCategory(Request $request, int $id): JsonResponse
    {
        $this->masterDataService->deleteItemCategory($id, $request->user()->id);

        return ResponseHelper::success(null, trans('admin.category_deleted'));
    }

    public function indexLocations(): JsonResponse
    {
        return ResponseHelper::success(
            LocationResource::collection($this->masterDataService->getMasterLocations()),
            trans('admin.location_list_success')
        );
    }

    public function storeLocation(StoreMasterLocationRequest $request): JsonResponse
    {
        $location = $this->masterDataService->createMasterLocation($request->validated());

        return ResponseHelper::success(new LocationResource($location), trans('admin.location_created'), 201);
    }

    public function updateLocation(UpdateMasterLocationRequest $request, int $id): JsonResponse
    {
        $location = $this->masterDataService->updateMasterLocation($id, $request->validated());

        return ResponseHelper::success(new LocationResource($location), trans('admin.location_updated'));
    }

    public function destroyLocation(Request $request, int $id): JsonResponse
    {
        $this->masterDataService->deleteMasterLocation($id, $request->user()->id);

        return ResponseHelper::success(null, trans('admin.location_deleted'));
    }
}
