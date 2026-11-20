<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterEmailRequest;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RegisterEmailController extends Controller
{
    public function __construct(private readonly RegisterService $registerService) {}

    public function __invoke(RegisterEmailRequest $request): JsonResponse
    {
        return $this->sendOtp($request);
    }

    public function sendOtp(RegisterEmailRequest $request): JsonResponse
    {
        try {
            $result = $this->registerService->step1Email($request->validated());

            return ResponseHelper::success(
                ['email' => $result['email'], 'otp_expires_at' => $result['otp_expires_at']],
                trans('auth.forgot_password_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422);
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            return ResponseHelper::error(null, trans('auth.register_failed').'. '.$th->getMessage());
        }
    }
}
