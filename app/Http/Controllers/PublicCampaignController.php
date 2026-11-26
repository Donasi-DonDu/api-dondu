<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Resources\CampaignCollection;
use App\Http\Resources\CampaignResource;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PublicCampaignController extends Controller
{
    public function __construct(private readonly CampaignService $campaignService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $this->getFilters($request);
            $perPage = (int) $request->input('per_page', 15);

            $campaigns = $this->campaignService->getAll($filters, $perPage);

            return ResponseHelper::success(
                new CampaignCollection($campaigns),
                trans('campaign.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('campaign.list_failed').'. '.$th->getMessage());
        }
    }

    public function show(string $slug): JsonResponse
    {
        try {
            $result = $this->campaignService->findPublicBySlug($slug);

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('campaign.detail_failed').'. '.$th->getMessage());
        }
    }

    private function getFilters(Request $request): array
    {
        return array_filter([
            'category_id' => $request->input('category_id'),
            'status' => $request->input('status') ?? 'aktif',
            'search' => $request->input('search'),
        ]);
    }
}
