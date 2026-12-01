<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyCallbackToken
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('services.payment_gateway.driver') === 'midtrans') {
            $midtransResponse = $this->verifyMidtransWebhook($request);
            if ($midtransResponse !== null) {
                return $midtransResponse;
            }

            return $next($request);
        }

        if (! $this->hasValidCallbackToken($request)) {
            return $this->unauthorizedResponse();
        }

        return $next($request);
    }

    private function verifyMidtransWebhook(Request $request): ?JsonResponse
    {
        $payload = $request->isJson() ? $request->json()->all() : $request->post();

        $signatureKey = $payload['signature_key'] ?? null;
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;

        if (
            ! is_string($signatureKey) || $signatureKey === ''
            || ! is_string($orderId) || $orderId === ''
            || ! is_string($statusCode) || $statusCode === ''
            || ! is_string($grossAmount) || $grossAmount === ''
        ) {
            return $this->unauthorizedResponse();
        }

        if (
            array_key_exists('transaction_code', $payload)
            && (! is_string($payload['transaction_code']) || $payload['transaction_code'] !== $orderId)
        ) {
            return $this->unauthorizedResponse();
        }

        $secretKey = config('services.midtrans.signature_key') ?: config('services.midtrans.server_key');
        if (! is_string($secretKey) || $secretKey === '') {
            return $this->unauthorizedResponse();
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$secretKey);
        if (! hash_equals($expectedSignature, $signatureKey)) {
            return $this->unauthorizedResponse();
        }

        if (str_starts_with($orderId, 'payment_notif_test_')) {
            return ResponseHelper::success([], trans('money_donation.webhook_processed'), Response::HTTP_OK);
        }

        return null;
    }

    private function hasValidCallbackToken(Request $request): bool
    {
        $expectedToken = config('services.payment_gateway.callback_token');
        $providedToken = $request->header('X-Callback-Token');

        return is_string($expectedToken)
            && $expectedToken !== ''
            && is_string($providedToken)
            && $providedToken !== ''
            && hash_equals($expectedToken, $providedToken);
    }

    private function unauthorizedResponse(): JsonResponse
    {
        return ResponseHelper::errorResponse(
            null,
            trans('money_donation.invalid_callback_token'),
            Response::HTTP_UNAUTHORIZED
        );
    }
}
