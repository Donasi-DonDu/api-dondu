<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexWithdrawalRequest;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Http\Resources\WithdrawalCollection;
use App\Http\Resources\WithdrawalResource;
use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WithdrawalService $withdrawalService) {}

    public function index(IndexWithdrawalRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $filters = array_filter([
                'campaign_id' => $validated['campaign_id'] ?? null,
                'status' => $validated['status'] ?? null,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $perPage = (int) ($validated['per_page'] ?? 15);

            $withdrawals = $this->withdrawalService->getByUserId($request->user()->id, $filters, $perPage);

            return ResponseHelper::success(
                new WithdrawalCollection($withdrawals),
                trans('withdrawal.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list fundraiser withdrawals.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('withdrawal.list_failed'), 500);
        }
    }

    public function store(StoreWithdrawalRequest $request): JsonResponse
    {
        try {
            $result = $this->withdrawalService->create($request->user(), $request->validated());

            return ResponseHelper::success(
                new WithdrawalResource($result['withdrawal']),
                trans('withdrawal.created'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to create withdrawal request.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('withdrawal.create_failed'), 500);
        }
    }
}
