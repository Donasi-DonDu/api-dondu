<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\OtpVerifyRequest;
use App\Http\Resources\VerifyOtpResource;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ForgotPasswordVerifyOtpController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    public function __invoke(OtpVerifyRequest $request): JsonResponse
    {
        return $this->verifyOtp($request);
    }

    public function verifyOtp(OtpVerifyRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->otpService->verify($data['email'], $data['otp']);

            return ResponseHelper::success(
                new VerifyOtpResource($result['otp'], $result['reset_token']),
                trans('auth.verify_otp_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Forgot password OTP verification failed.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.verify_otp_failed'), 500);
        }
    }
}
