<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexDonationHistoryRequest;
use App\Http\Resources\DonationHistoryCollection;
use App\Services\DonationHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class DonationHistoryController extends Controller
{
    public function __construct(private readonly DonationHistoryService $donationHistoryService) {}

    public function index(IndexDonationHistoryRequest $request): JsonResponse
    {
        try {
            $filters = $request->validated();
            $paginated = $this->donationHistoryService->getHistory($request->user()->id, $filters);

            return ResponseHelper::success(
                new DonationHistoryCollection($paginated),
                trans('donation_history.history_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve donation history.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('donation_history.history_failed'), 500);
        }
    }
}
