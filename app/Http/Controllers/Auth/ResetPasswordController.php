<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResetPasswordMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\ResetPasswordService;
use Illuminate\Http\JsonResponse;

class ResetPasswordController extends Controller
{
    public function __construct(private readonly ResetPasswordService $resetPasswordService) {}

    public function __invoke(ResetPasswordRequest $request): JsonResponse
    {
        $this->resetPasswordService->reset($request->validated());

        return response()->json([
            'message' => ResetPasswordMessage::SUCCESS,
            'data' => null,
        ]);
    }
}
