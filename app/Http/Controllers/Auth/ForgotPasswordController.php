<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ForgotPasswordMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;

class ForgotPasswordController extends Controller
{
    public function __construct(private readonly ForgotPasswordService $forgotPasswordService) {}

    public function __invoke(ForgotPasswordRequest $request): JsonResponse
    {
        $this->forgotPasswordService->sendOtp($request->validated());

        return response()->json([
            'message' => ForgotPasswordMessage::SUCCESS,
            'data' => null,
        ]);
    }
}
