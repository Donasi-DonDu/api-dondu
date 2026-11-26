<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewCampaignRequest;
use App\Http\Resources\CampaignCollection;
use App\Http\Resources\CampaignResource;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignReviewController extends Controller
{
    public function __construct(private readonly CampaignService $campaignService) {}

    public function index(Request $request): JsonResponse
    {
        $campaigns = $this->campaignService->getAll(
            ['status' => $request->input('status', 'menunggu_verifikasi')],
            (int) $request->input('per_page', 15)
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
            return ResponseHelper::error(null, $e->getMessage(), 422);
        }
    }

    public function approve(ReviewCampaignRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, 'aktif');
    }

    public function reject(ReviewCampaignRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, 'ditolak');
    }

    public function revision(ReviewCampaignRequest $request, int $id): JsonResponse
    {
        return $this->review($request, $id, 'perlu_perbaikan');
    }

    private function review(ReviewCampaignRequest $request, int $id, string $status): JsonResponse
    {
        try {
            $result = $this->campaignService->review($id, $status, $request->validated('admin_notes'));

            return ResponseHelper::success(
                new CampaignResource($result['campaign']->load(['category', 'user'])),
                trans("campaign.{$status}")
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('campaign.review_failed').'. '.$th->getMessage(), 500);
        }
    }
}
