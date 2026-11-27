<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreCampaignItemDonationRequest;
use App\Http\Requests\UpdateCampaignItemDonationRequest;
use App\Http\Resources\ItemDonationResource;
use App\Services\CampaignItemDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignItemDonationController extends Controller
{
    public function __construct(private readonly CampaignItemDonationService $itemDonationService) {}

    public function index(Request $request, int $campaignId): JsonResponse
    {
        try {
            $items = $this->itemDonationService->listByCampaign($campaignId, (int) $request->user()->id);

            return ResponseHelper::success(
                ItemDonationResource::collection($items),
                trans('campaign.item_list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list campaign item donations.', ['campaign_id' => $campaignId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.item_list_failed'), 500);
        }
    }

    public function store(StoreCampaignItemDonationRequest $request, int $campaignId): JsonResponse
    {
        try {
            $item = $this->itemDonationService->create(
                $campaignId,
                (int) $request->user()->id,
                $request->validated()
            );

            return ResponseHelper::success(
                new ItemDonationResource($item),
                trans('campaign.item_created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create campaign item donation.', ['campaign_id' => $campaignId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.item_create_failed'), 500);
        }
    }

    public function show(Request $request, int $campaignId, int $itemId): JsonResponse
    {
        try {
            $item = $this->itemDonationService->findForCampaign($campaignId, $itemId, (int) $request->user()->id);

            return ResponseHelper::success(
                new ItemDonationResource($item),
                trans('campaign.item_detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve campaign item donation.', ['campaign_id' => $campaignId, 'item_id' => $itemId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.item_detail_failed'), 500);
        }
    }

    public function update(UpdateCampaignItemDonationRequest $request, int $campaignId, int $itemId): JsonResponse
    {
        try {
            $item = $this->itemDonationService->update(
                $campaignId,
                $itemId,
                (int) $request->user()->id,
                $request->validated()
            );

            return ResponseHelper::success(
                new ItemDonationResource($item),
                trans('campaign.item_updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update campaign item donation.', ['campaign_id' => $campaignId, 'item_id' => $itemId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.item_update_failed'), 500);
        }
    }

    public function destroy(Request $request, int $campaignId, int $itemId): JsonResponse
    {
        try {
            $this->itemDonationService->delete($campaignId, $itemId, (int) $request->user()->id);

            return ResponseHelper::success(null, trans('campaign.item_deleted'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete campaign item donation.', ['campaign_id' => $campaignId, 'item_id' => $itemId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.item_delete_failed'), 500);
        }
    }
}
