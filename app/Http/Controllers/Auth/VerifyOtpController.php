<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\VerifyOtpMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\VerifyOtpResource;
use App\Services\VerifyOtpService;
use Illuminate\Http\JsonResponse;

class VerifyOtpController extends Controller
{
    public function __construct(private readonly VerifyOtpService $verifyOtpService) {}

    public function __invoke(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->verifyOtpService->verify($request->validated());

        return response()->json([
            'message' => VerifyOtpMessage::SUCCESS,
            'data' => new VerifyOtpResource($result['otp'], $result['reset_token']),
        ]);
    }
}
