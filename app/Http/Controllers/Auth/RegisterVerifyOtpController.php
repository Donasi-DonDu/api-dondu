<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterVerifyOtpRequest;
use App\Http\Resources\RegisterVerifyOtpResource;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RegisterVerifyOtpController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(RegisterVerifyOtpRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->registerService->verifyOtp($data['email'], $data['otp']);

            return ResponseHelper::success(
                new RegisterVerifyOtpResource(
                    email: $result['email'],
                    registrationToken: $result['registration_token'],
                    expiresAt: $result['expires_at'],
                ),
                trans('auth.register_otp_verified')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Registration OTP verification failed with unexpected error.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.register_failed'), 500);
        }
    }
}
