<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreCampaignLocationRequest;
use App\Http\Requests\UpdateCampaignLocationRequest;
use App\Http\Resources\LocationResource;
use App\Services\CampaignLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignLocationController extends Controller
{
    public function __construct(private readonly CampaignLocationService $locationService) {}

    public function index(Request $request, int $campaignId): JsonResponse
    {
        try {
            $locations = $this->locationService->listByCampaign($campaignId, (int) $request->user()->id);

            return ResponseHelper::success(
                LocationResource::collection($locations),
                trans('campaign.location_list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list campaign locations.', ['campaign_id' => $campaignId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.location_list_failed'), 500);
        }
    }

    public function store(StoreCampaignLocationRequest $request, int $campaignId): JsonResponse
    {
        try {
            $location = $this->locationService->create(
                $campaignId,
                (int) $request->user()->id,
                $request->validated()
            );

            return ResponseHelper::success(
                new LocationResource($location),
                trans('campaign.location_created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create campaign location.', ['campaign_id' => $campaignId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.location_create_failed'), 500);
        }
    }

    public function show(Request $request, int $campaignId, int $locationId): JsonResponse
    {
        try {
            $location = $this->locationService->findForCampaign($campaignId, $locationId, (int) $request->user()->id);

            return ResponseHelper::success(
                new LocationResource($location),
                trans('campaign.location_detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve campaign location.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.location_detail_failed'), 500);
        }
    }

    public function update(UpdateCampaignLocationRequest $request, int $campaignId, int $locationId): JsonResponse
    {
        try {
            $location = $this->locationService->update(
                $campaignId,
                $locationId,
                (int) $request->user()->id,
                $request->validated()
            );

            return ResponseHelper::success(
                new LocationResource($location),
                trans('campaign.location_updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update campaign location.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.location_update_failed'), 500);
        }
    }

    public function destroy(Request $request, int $campaignId, int $locationId): JsonResponse
    {
        try {
            $this->locationService->delete($campaignId, $locationId, (int) $request->user()->id);

            return ResponseHelper::success(null, trans('campaign.location_deleted'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete campaign location.', ['campaign_id' => $campaignId, 'location_id' => $locationId, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.location_delete_failed'), 500);
        }
    }
}
