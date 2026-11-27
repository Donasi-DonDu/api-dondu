<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\ResetPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ResetPasswordController extends Controller
{
    public function __construct(private readonly ResetPasswordService $resetPasswordService) {}

    public function __invoke(ResetPasswordRequest $request): JsonResponse
    {
        return $this->resetPassword($request);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $this->resetPasswordService->reset($data);

            return ResponseHelper::success(null, trans('auth.reset_password_success'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Password reset failed with unexpected error.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.reset_password_failed'), 500);
        }
    }
}
