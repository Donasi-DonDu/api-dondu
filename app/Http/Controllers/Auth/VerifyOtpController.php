<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\VerifyOtpResource;
use App\Services\VerifyOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class VerifyOtpController extends Controller
{
    public function __construct(private readonly VerifyOtpService $verifyOtpService) {}

    public function __invoke(VerifyOtpRequest $request): JsonResponse
    {
        return $this->verifyOtp($request);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $result = DB::transaction(fn () => $this->verifyOtpService->verify($data));

            return ResponseHelper::success(
                new VerifyOtpResource($result['otp'], $result['reset_token']),
                trans('auth.verify_otp_success')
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
