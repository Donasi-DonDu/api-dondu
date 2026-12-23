<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexFundraiserDonationRequest;
use App\Http\Resources\MoneyDonationResource;
use App\Services\MoneyDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FundraiserDonationController extends Controller
{
    public function __construct(private readonly MoneyDonationService $moneyDonationService) {}

    public function index(IndexFundraiserDonationRequest $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validated();
            $filters = array_filter([
                'payment_status' => $validated['payment_status'] ?? null,
                'search' => $validated['search'] ?? null,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $perPage = (int) ($validated['per_page'] ?? 15);

            $result = $this->moneyDonationService->getFundraiserCampaignDonations(
                $id,
                $request->user()->id,
                $filters,
                $perPage
            );

            $paginator = $result['money_donations'];

            $pagination = [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ];

            return ResponseHelper::success([
                'money_summary' => $result['money_summary'],
                'money_donations' => MoneyDonationResource::collection($paginator->items())->resolve($request),
                // Deprecated: data.pagination for backward compatibility
                'pagination' => $pagination,
            ], trans('money_donation.list_success'), 200, ['pagination' => $pagination]);
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list fundraiser campaign donations.', ['campaign_id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('money_donation.list_failed'), 500);
        }
    }
}
