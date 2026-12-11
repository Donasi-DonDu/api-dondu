<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\StoreCampaignItemRequirementRequest;
use App\Http\Requests\SyncCampaignItemRequirementsRequest;
use App\Http\Requests\UpdateCampaignItemRequirementRequest;
use App\Http\Resources\CampaignItemRequirementResource;
use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Services\CampaignItemRequirementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignItemRequirementController extends Controller
{
    public function __construct(private readonly CampaignItemRequirementService $requirementService) {}

    public function index(Request $request, Campaign $campaign): JsonResponse
    {
        $requirements = $this->requirementService->list($campaign, (int) $request->user()->id);

        return ResponseHelper::success(
            CampaignItemRequirementResource::collection($requirements),
            trans('campaign.item_list_success')
        );
    }

    public function store(StoreCampaignItemRequirementRequest $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['item_category_ids'])) {
            $requirements = $this->requirementService->createBulk(
                $campaign,
                (int) $request->user()->id,
                $validated['item_category_ids']
            );

            return ResponseHelper::success(
                CampaignItemRequirementResource::collection($requirements),
                trans('campaign.item_created'),
                201
            );
        }

        $requirement = $this->requirementService->create($campaign, (int) $request->user()->id, $validated);

        return ResponseHelper::success(
            new CampaignItemRequirementResource($requirement),
            trans('campaign.item_created'),
            201
        );
    }

    public function sync(SyncCampaignItemRequirementsRequest $request, Campaign $campaign): JsonResponse
    {
        $requirements = $this->requirementService->sync(
            $campaign,
            (int) $request->user()->id,
            $request->validated('item_category_ids')
        );

        return ResponseHelper::success(
            CampaignItemRequirementResource::collection($requirements),
            trans('campaign.item_updated')
        );
    }

    public function show(Request $request, Campaign $campaign, CampaignItemRequirement $requirement): JsonResponse
    {
        $found = $this->requirementService->find($campaign, $requirement, (int) $request->user()->id);

        return ResponseHelper::success(
            new CampaignItemRequirementResource($found),
            trans('campaign.item_detail_success')
        );
    }

    public function update(UpdateCampaignItemRequirementRequest $request, Campaign $campaign, CampaignItemRequirement $requirement): JsonResponse
    {
        $updated = $this->requirementService->update($campaign, $requirement, (int) $request->user()->id, $request->validated());

        return ResponseHelper::success(
            new CampaignItemRequirementResource($updated),
            trans('campaign.item_updated')
        );
    }

    public function destroy(Request $request, Campaign $campaign, CampaignItemRequirement $requirement): JsonResponse
    {
        $this->requirementService->delete($campaign, $requirement, (int) $request->user()->id);

        return ResponseHelper::success(null, trans('campaign.item_deleted'));
    }
}
