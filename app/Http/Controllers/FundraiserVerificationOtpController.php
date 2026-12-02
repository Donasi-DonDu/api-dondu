<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\SendFundraiserVerificationOtpRequest;
use App\Http\Requests\VerifyFundraiserVerificationOtpRequest;
use App\Http\Resources\FundraiserOtpResource;
use App\Services\FundraiserVerificationOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class FundraiserVerificationOtpController extends Controller
{
    public function __construct(
        private readonly FundraiserVerificationOtpService $otpService,
    ) {}

    public function send(SendFundraiserVerificationOtpRequest $request): JsonResponse
    {
        try {
            $result = $this->otpService->send($request->user());

            return ResponseHelper::success(
                new FundraiserOtpResource($result),
                trans('fundraiser.otp_sent')
            );
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to send fundraiser verification OTP.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.submit_failed'), 500);
        }
    }

    public function verify(VerifyFundraiserVerificationOtpRequest $request): JsonResponse
    {
        try {
            $this->otpService->verify($request->user(), $request->validated('otp'));

            return ResponseHelper::success(null, trans('fundraiser.otp_verified'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to verify fundraiser verification OTP.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('fundraiser.submit_failed'), 500);
        }
    }
}
