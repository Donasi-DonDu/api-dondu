<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterSendOtpRequest;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RegisterSendOtpController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(RegisterSendOtpRequest $request): JsonResponse
    {
        try {
            $email = $request->validated('email');
            $result = $this->registerService->sendOtp($email);

            return ResponseHelper::success(
                $result,
                trans('auth.register_otp_sent')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Registration OTP dispatch failed with unexpected error.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.register_failed'), 500);
        }
    }
}
