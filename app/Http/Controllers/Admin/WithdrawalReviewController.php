<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WithdrawalStatus;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexWithdrawalRequest;
use App\Http\Requests\VerifyWithdrawalRequest;
use App\Http\Resources\WithdrawalCollection;
use App\Http\Resources\WithdrawalResource;
use App\Services\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class WithdrawalReviewController extends Controller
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

            $withdrawals = $this->withdrawalService->getAll($filters, $perPage);

            return ResponseHelper::success(
                new WithdrawalCollection($withdrawals),
                trans('withdrawal.list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list admin withdrawals.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('withdrawal.list_failed'), 500);
        }
    }

    public function verify(VerifyWithdrawalRequest $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validated();
            $result = $this->withdrawalService->verify($id, $request->user(), $validated);

            $message = match ($validated['status']) {
                WithdrawalStatus::Approved->value => trans('withdrawal.verified_approved'),
                WithdrawalStatus::Processing->value => trans('withdrawal.verified_processing'),
                WithdrawalStatus::Disbursed->value => trans('withdrawal.verified_disbursed'),
                default => trans('withdrawal.verified_rejected'),
            };

            return ResponseHelper::success(
                new WithdrawalResource($result['withdrawal']),
                $message
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to verify withdrawal.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('withdrawal.verify_failed'), 500);
        }
    }
}
