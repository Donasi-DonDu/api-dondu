<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreCampaignLocationRequest;
use App\Http\Requests\UpdateCampaignLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Campaign;
use App\Models\Location;
use App\Services\CampaignLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignLocationController extends Controller
{
    public function __construct(private readonly CampaignLocationService $locationService) {}

    public function index(Request $request, Campaign $campaign): JsonResponse
    {
        $locations = $this->locationService->list($campaign, (int) $request->user()->id);

        return ResponseHelper::success(
            LocationResource::collection($locations),
            trans('campaign.location_list_success')
        );
    }

    public function store(StoreCampaignLocationRequest $request, Campaign $campaign): JsonResponse
    {
        $location = $this->locationService->attachOrCreate($campaign, (int) $request->user()->id, $request->validated());

        return ResponseHelper::success(
            new LocationResource($location),
            trans('campaign.location_created'),
            201
        );
    }

    public function show(Request $request, Campaign $campaign, Location $location): JsonResponse
    {
        $found = $this->locationService->find($campaign, $location, (int) $request->user()->id);

        return ResponseHelper::success(
            new LocationResource($found),
            trans('campaign.location_detail_success')
        );
    }

    public function update(UpdateCampaignLocationRequest $request, Campaign $campaign, Location $location): JsonResponse
    {
        $updated = $this->locationService->update($campaign, $location, (int) $request->user()->id, $request->validated());

        return ResponseHelper::success(
            new LocationResource($updated),
            trans('campaign.location_updated')
        );
    }

    public function destroy(Request $request, Campaign $campaign, Location $location): JsonResponse
    {
        $this->locationService->delete($campaign, $location, (int) $request->user()->id);

        return ResponseHelper::success(null, trans('campaign.location_deleted'));
    }
}
