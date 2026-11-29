<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\PaymentWebhookRequest;
use App\Services\MoneyDonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PaymentWebhookController extends Controller
{
    public function __construct(private readonly MoneyDonationService $moneyDonationService) {}

    public function __invoke(PaymentWebhookRequest $request): JsonResponse
    {
        try {
            $result = $this->moneyDonationService->handleWebhook($request->validated());

            return ResponseHelper::success($result, trans('money_donation.webhook_processed'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to process payment webhook.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('money_donation.webhook_failed'), 500);
        }
    }
}
