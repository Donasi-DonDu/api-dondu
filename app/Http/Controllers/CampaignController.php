<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexMyCampaignRequest;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\SubmitCampaignRequest;
use App\Http\Requests\UpdateCampaignRequest;
use App\Http\Resources\CampaignCollection;
use App\Http\Resources\CampaignResource;
use App\Services\CampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CampaignController extends Controller
{
    public function __construct(private readonly CampaignService $campaignService) {}

    public function index(IndexMyCampaignRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $filters = array_filter([
                'category_id' => $validated['category_id'] ?? null,
                'status' => $validated['status'] ?? null,
                'search' => $validated['search'] ?? null,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $perPage = (int) ($validated['per_page'] ?? 15);

            $campaigns = $this->campaignService->getByUserId((int) $request->user()->id, $filters, $perPage);

            return ResponseHelper::success(
                new CampaignCollection($campaigns),
                trans('campaign.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list user campaigns.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.list_failed'), 500);
        }
    }

    public function store(StoreCampaignRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['user_id'] = (int) $request->user()->id;

            $result = $this->campaignService->create($data);

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create campaign.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.create_failed'), 500);
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->campaignService->findOwnedById($id, (int) $request->user()->id);

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve owned campaign.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.detail_failed'), 500);
        }
    }

    public function preview(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->campaignService->findOwnedById($id, (int) $request->user()->id);

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.preview_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve campaign preview.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.preview_failed'), 500);
        }
    }

    public function update(UpdateCampaignRequest $request, int $id): JsonResponse
    {
        try {
            $data = $request->validated();

            $result = $this->campaignService->update($id, $data, (int) $request->user()->id);

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update campaign.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.update_failed'), 500);
        }
    }

    public function submit(SubmitCampaignRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->campaignService->submit($id, (int) $request->user()->id);

            return ResponseHelper::success(
                new CampaignResource($result['campaign']),
                trans('campaign.submitted')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to submit campaign.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.submit_failed'), 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->campaignService->delete($id, (int) $request->user()->id);

            return ResponseHelper::success(
                null,
                trans('campaign.deleted')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to delete campaign.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('campaign.delete_failed'), 500);
        }
    }
}
