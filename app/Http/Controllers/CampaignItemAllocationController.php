<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreItemDonationLocationRequest;
use App\Http\Requests\UpdateItemDonationLocationRequest;
use App\Http\Resources\ItemDonationLocationResource;
use App\Services\CampaignLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignItemAllocationController extends Controller
{
    public function __construct(private readonly CampaignLocationService $locationService) {}

    public function index(Request $request, int $campaignId, int $locationId): JsonResponse
    {
        try {
            $allocations = $this->locationService->listAllocations($campaignId, $locationId, (int) $request->user()->id);

            return ResponseHelper::success(
                ItemDonationLocationResource::collection($allocations),
                trans('campaign.allocation_list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list item allocations.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.allocation_list_failed'), 500);
        }
    }

    public function store(StoreItemDonationLocationRequest $request, int $campaignId, int $locationId): JsonResponse
    {
        try {
            $allocation = $this->locationService->upsertAllocation(
                $campaignId,
                $locationId,
                (int) $request->user()->id,
                $request->validated()
            );

            return ResponseHelper::success(
                new ItemDonationLocationResource($allocation),
                trans('campaign.allocation_saved'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to save item allocation.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.allocation_save_failed'), 500);
        }
    }

    public function update(UpdateItemDonationLocationRequest $request, int $campaignId, int $locationId, int $allocationId): JsonResponse
    {
        try {
            $allocation = $this->locationService->updateAllocation(
                $campaignId,
                $locationId,
                $allocationId,
                (int) $request->user()->id,
                $request->validated()
            );

            return ResponseHelper::success(
                new ItemDonationLocationResource($allocation),
                trans('campaign.allocation_updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update item allocation.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'allocation_id' => $allocationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.allocation_update_failed'), 500);
        }
    }

    public function destroy(Request $request, int $campaignId, int $locationId, int $allocationId): JsonResponse
    {
        try {
            $this->locationService->deleteAllocation(
                $campaignId,
                $locationId,
                $allocationId,
                (int) $request->user()->id
            );

            return ResponseHelper::success(null, trans('campaign.allocation_deleted'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete item allocation.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'allocation_id' => $allocationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.allocation_delete_failed'), 500);
        }
    }
}
