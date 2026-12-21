<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CampaignStatus;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeactivateCampaignRequest;
use App\Http\Requests\IndexAdminCampaignRequest;
use App\Http\Requests\ReviewCampaignRequest;
use App\Http\Resources\CampaignCollection;
use App\Http\Resources\CampaignResource;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignReviewController extends Controller
{
    public function __construct(private readonly CampaignService $campaignService) {}

    public function index(IndexAdminCampaignRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $campaigns = $this->campaignService->getAll(
            ['status' => $validated['status'] ?? CampaignStatus::PENDING_VERIFICATION->value],
            (int) ($validated['per_page'] ?? 15)
        );

        return ResponseHelper::success(
            new CampaignCollection($campaigns),
            trans('campaign.pending_list_retrieved')
        );
    }

    public function show(int $id): JsonResponse
    {
        try {
            return ResponseHelper::success(
                new CampaignResource($this->campaignService->findById($id)['campaign']),
                trans('campaign.detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        }
    }

    public function approve(ReviewCampaignRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, CampaignStatus::ACTIVE->value);
    }

    public function reject(ReviewCampaignRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, CampaignStatus::REJECTED->value);
    }

    public function revision(ReviewCampaignRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, CampaignStatus::REVISION_NEEDED->value);
    }

    public function deactivate(DeactivateCampaignRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->campaignService->deactivate(
                $id,
                $request->validated('admin_notes'),
                $request->user()?->id
            );

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.deactivated_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to deactivate campaign.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.deactivate_failed'), 500);
        }
    }

    private function review(ReviewCampaignRequest $request, int $id, string $status): JsonResponse
    {
        try {
            $result = $this->campaignService->review(
                $id,
                $status,
                $request->validated('admin_notes'),
                $request->user()?->id
            );

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans("campaign.{$status}")
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to review campaign.', ['campaign_id' => $id, 'status' => $status, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.review_failed'), 500);
        }
    }
}
