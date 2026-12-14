<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexItemCategoryRequest;
use App\Http\Resources\ItemCategoryResource;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;

class ItemCategoryController extends Controller
{
    public function __construct(private readonly MasterDataService $masterDataService) {}

    public function index(IndexItemCategoryRequest $request): JsonResponse
    {
        $categories = $this->masterDataService->getPublicItemCategories($request->validated());

        return ResponseHelper::success(
            ItemCategoryResource::collection($categories),
            trans('admin.category_list_success')
        );
    }
}
