<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexItemDonationRequest;
use App\Http\Requests\StoreItemDonationRequest;
use App\Http\Resources\ItemDonationCollection;
use App\Http\Resources\ItemDonationResource;
use App\Services\ItemDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ItemDonationController extends Controller
{
    public function __construct(private readonly ItemDonationService $itemDonationService) {}

    public function store(StoreItemDonationRequest $request): JsonResponse
    {
        try {
            $result = $this->itemDonationService->create($request->user()->id, $request->validated());

            return ResponseHelper::success(
                new ItemDonationResource($result['item_donation']),
                trans('item_donation.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create item donation.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.create_failed'), 500);
        }
    }

    public function history(IndexItemDonationRequest $request): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 15);
            $donations = $this->itemDonationService->getHistory($request->user()->id, $perPage);

            return ResponseHelper::success(
                new ItemDonationCollection($donations),
                trans('item_donation.history_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve item donation history.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.history_failed'), 500);
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->itemDonationService->findDetail($id, $request->user());

            return ResponseHelper::success(
                new ItemDonationResource($result['item_donation']),
                trans('item_donation.detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve item donation detail.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.detail_failed'), 500);
        }
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->itemDonationService->cancel($id, $request->user()->id);

            return ResponseHelper::success(
                new ItemDonationResource($result['item_donation']),
                trans('item_donation.cancelled')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to cancel item donation.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('item_donation.cancel_failed'), 500);
        }
    }
}
