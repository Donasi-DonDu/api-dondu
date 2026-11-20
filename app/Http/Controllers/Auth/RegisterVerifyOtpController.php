<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\OtpVerifyRequest;
use App\Http\Resources\RegisterVerifyOtpResource;
use App\Services\OtpService;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RegisterVerifyOtpController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(OtpVerifyRequest $request): JsonResponse
    {
        return $this->verifyOtp($request);
    }

    public function verifyOtp(OtpVerifyRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = $this->registerService->step2Otp($data['email'], $data['otp']);

            return ResponseHelper::success(
                new RegisterVerifyOtpResource($result['otp'], $result['registration_token']),
                trans('auth.otp_verified')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('auth.verify_otp_failed').'. '.$th->getMessage());
        }
    }
}
