<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexMoneyDonationRequest;
use App\Http\Requests\StoreMoneyDonationRequest;
use App\Http\Resources\MoneyDonationCollection;
use App\Http\Resources\MoneyDonationResource;
use App\Services\MoneyDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class MoneyDonationController extends Controller
{
    public function __construct(private readonly MoneyDonationService $moneyDonationService) {}

    public function store(StoreMoneyDonationRequest $request): JsonResponse
    {
        try {
            $result = $this->moneyDonationService->create($request->user(), $request->validated());

            return ResponseHelper::success(
                new MoneyDonationResource($result['money_donation']),
                trans('money_donation.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (RuntimeException $e) {
            Log::warning('Payment gateway failed while creating money donation.', ['exception' => $e]);

            return ResponseHelper::error(null, trans('money_donation.gateway_failed'), 502);
        } catch (Throwable $th) {
            Log::error('Failed to create money donation.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('money_donation.create_failed'), 500);
        }
    }

    public function history(IndexMoneyDonationRequest $request): JsonResponse
    {
        try {
            $perPage = (int) ($request->validated()['per_page'] ?? 15);
            $donations = $this->moneyDonationService->getHistory($request->user()->id, $perPage);

            return ResponseHelper::success(
                new MoneyDonationCollection($donations),
                trans('money_donation.history_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve money donation history.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('money_donation.history_failed'), 500);
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $result = $this->moneyDonationService->findDetail($id, $request->user());

            return ResponseHelper::success(
                new MoneyDonationResource($result['money_donation']),
                trans('money_donation.detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve money donation detail.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('money_donation.detail_failed'), 500);
        }
    }
}
