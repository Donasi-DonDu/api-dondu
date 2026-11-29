<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexFundraiserDonationRequest;
use App\Http\Requests\UpdateItemAllocationStatusRequest;
use App\Http\Resources\FundraiserItemAllocationResource;
use App\Services\ItemDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FundraiserDonationController extends Controller
{
    public function __construct(private readonly ItemDonationService $itemDonationService) {}

    public function index(IndexFundraiserDonationRequest $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validated();
            $filters = array_filter([
                'status' => $validated['status'] ?? null,
                'code' => $validated['code'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $perPage = (int) ($validated['per_page'] ?? 15);

            $result = $this->itemDonationService->getFundraiserCampaignDonations(
                $id,
                $request->user()->id,
                $filters,
                $perPage
            );

            $paginator = $result['allocations'];

            return ResponseHelper::success([
                'money_summary' => $result['money_summary'],
                'money_donations' => $result['money_donations'],
                'item_progress' => $result['item_progress'],
                'item_donations' => FundraiserItemAllocationResource::collection($paginator->items())->resolve($request),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ], trans('item_donation.monitoring_success'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list fundraiser campaign donations.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.monitoring_failed'), 500);
        }
    }

    public function receive(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->itemDonationService->receiveAllocation($id, $request->user());

            return ResponseHelper::success(
                new FundraiserItemAllocationResource($result['allocation']),
                trans('item_donation.received')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to receive item allocation.', ['allocation_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.receive_failed'), 500);
        }
    }

    public function updateStatus(UpdateItemAllocationStatusRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->itemDonationService->updateAllocationStatus(
                $id,
                $request->user(),
                $request->validated()['status']
            );

            return ResponseHelper::success(
                new FundraiserItemAllocationResource($result['allocation']),
                trans('item_donation.status_updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update item allocation status.', ['allocation_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.status_update_failed'), 500);
        }
    }
}
