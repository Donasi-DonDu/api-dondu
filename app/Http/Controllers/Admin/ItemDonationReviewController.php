<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemDonationStatus;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectItemDonationRequest;
use App\Http\Resources\ItemDonationResource;
use App\Services\ItemDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemDonationReviewController extends Controller
{
    public function __construct(private readonly ItemDonationService $itemDonationService) {}

    public function show(Request $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->findDetail($id, $request->user());

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.detail_success')
        );
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->moderate(
            $id,
            $request->user(),
            ItemDonationStatus::Available->value
        );

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.approved')
        );
    }

    public function reject(RejectItemDonationRequest $request, int $id): JsonResponse
    {
        $result = $this->itemDonationService->moderate(
            $id,
            $request->user(),
            ItemDonationStatus::Rejected->value,
            $request->validated()['rejection_reason']
        );

        return ResponseHelper::success(
            new ItemDonationResource($result['item_donation']),
            trans('item_donation.rejected')
        );
    }
}
