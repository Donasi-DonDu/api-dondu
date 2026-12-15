<?php

namespace App\Http\Controllers;

use App\Enums\ItemDonationStatus;
use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexItemDonationRequest;
use App\Http\Requests\IndexMyItemDonationRequest;
use App\Http\Requests\StoreItemDonationRequest;
use App\Http\Requests\UpdateItemDonationRequest;
use App\Http\Requests\UpdateItemDonationStatusRequest;
use App\Http\Resources\ItemDonationCollection;
use App\Http\Resources\ItemDonationFilterResource;
use App\Http\Resources\ItemDonationResource;
use App\Services\ItemDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemDonationController extends Controller
{
    public function __construct(private readonly ItemDonationService $itemDonationService) {}

    public function index(IndexItemDonationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 15);
        $donations = $this->itemDonationService->getPublic($validated, $perPage);

        return ResponseHelper::success(
            new ItemDonationCollection($donations),
            trans('item_donation.list_success')
        );
    }

    public function filters(): JsonResponse
    {
        $options = $this->itemDonationService->getFilterOptions();

        return ResponseHelper::success(
            new ItemDonationFilterResource($options),
            trans('item_donation.filters_success')
        );
    }

    public function myIndex(IndexMyItemDonationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 15);
        $donations = $this->itemDonationService->getMine($request->user()->id, $validated, $perPage);

        return ResponseHelper::success(
            new ItemDonationCollection($donations),
            trans('item_donation.history_success')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->findDetail($id, $request->user('sanctum'));

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.detail_success')
        );
    }

    public function store(StoreItemDonationRequest $request): JsonResponse
    {
        $result = $this->itemDonationService->create($request->user(), $request->validated());
        $message = $result['item_donation']->status === ItemDonationStatus::Draft
            ? trans('item_donation.draft_saved')
            : trans('item_donation.created');

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            $message,
            201
        );
    }

    public function update(UpdateItemDonationRequest $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->update($id, $request->user(), $request->validated());

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.updated')
        );
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->submit($id, $request->user());

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.submitted')
        );
    }

    public function updateStatus(UpdateItemDonationStatusRequest $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->updateStatus(
            $id,
            $request->user(),
            $request->validated()['status']
        );

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.status_updated')
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->itemDonationService->delete($id, $request->user());

        return ResponseHelper::success(null, trans('item_donation.deleted'));
    }
}
