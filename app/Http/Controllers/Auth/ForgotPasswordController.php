<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ForgotPasswordController extends Controller
{
    public function __construct(private readonly ForgotPasswordService $forgotPasswordService) {}

    public function __invoke(ForgotPasswordRequest $request): JsonResponse
    {
        return $this->forgotPassword($request);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $this->forgotPasswordService->sendOtp($data);

            return ResponseHelper::success(null, trans('auth.forgot_password_success'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Forgot password OTP dispatch failed.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.forgot_password_failed'), 500);
        }
    }
}
